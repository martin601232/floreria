<?php

namespace Tests\Feature;

use App\Jobs\SendVoucherEmail;
use App\Jobs\SendVoucherWhatsApp;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherCampaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Kstmostofa\LaravelWhatsApp\Facades\WhatsApp;
use Tests\TestCase;

class VoucherCampaignControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_import_creates_one_unique_encrypted_voucher_per_phone(): void
    {
        $staff = User::factory()->create();
        $csv = UploadedFile::fake()->createWithContent(
            'clientes.csv',
            "nombre,telefono,email\nAna Flores,5491112345678,ana@example.com\nAna Flores,5491112345678,\nLuz Verde,5491198765432,\n",
        );

        $response = $this->actingAs($staff)->post(route('campaigns.store'), [
            'name' => 'Gracias por acompañarnos',
            'discount_percentage' => 20,
            'customers_file' => $csv,
        ]);

        $campaign = VoucherCampaign::query()->firstOrFail();
        $response->assertRedirect(route('campaigns.show', $campaign));
        $response->assertSessionHas('status', '2 vouchers generados.');
        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseHas('customers', [
            'phone' => '5491112345678',
            'email' => 'ana@example.com',
        ]);
        $this->assertDatabaseCount('vouchers', 2);

        $vouchers = $campaign->vouchers()->with('customer')->orderBy('id')->get();
        $this->assertNotSame($vouchers[0]->token, $vouchers[1]->token);
        $this->assertSame(hash('sha256', $vouchers[0]->token), $vouchers[0]->token_hash);
        $this->assertNotSame($vouchers[0]->token, DB::table('vouchers')->where('id', $vouchers[0]->id)->value('token'));

        $showResponse = $this->get(route('campaigns.show', $campaign));
        $showResponse->assertOk();
        $showResponse->assertSee('data:image/svg+xml;base64', false);
        $showResponse->assertSee('Enviar WhatsApp');
        $showResponse->assertSee('Enviar correo');
        $showResponse->assertSee(route('vouchers.email.send', $vouchers[0]), false);
    }

    public function test_bulk_email_button_queues_one_job_per_client_with_email(): void
    {
        Bus::fake();
        config(['mail.default' => 'smtp']);

        $staff = User::factory()->create();
        $csv = UploadedFile::fake()->createWithContent(
            'clientes.csv',
            "nombre,telefono,email\nAna,5491112345678,ana@example.com\nLuz,5491198765432,\n",
        );

        $campaignResponse = $this->actingAs($staff)->post(route('campaigns.store'), [
            'name' => 'Envio masivo',
            'discount_percentage' => 20,
            'customers_file' => $csv,
        ]);

        $campaignResponse->assertSessionDoesntHaveErrors();
        $campaign = VoucherCampaign::query()->firstOrFail();

        $response = $this->actingAs($staff)->post(route('campaigns.emails.send', $campaign));

        $response->assertRedirect();
        $response->assertSessionHas('status', '1 correos encolados para envío.');
        Bus::assertDispatchedTimes(SendVoucherEmail::class, 1);
    }

    public function test_individual_email_button_queues_only_one_voucher(): void
    {
        Bus::fake();
        config(['mail.default' => 'smtp']);

        $staff = User::factory()->create();
        $csv = UploadedFile::fake()->createWithContent(
            'clientes.csv',
            "nombre,telefono,email\nAna,5491112345678,ana@example.com\n",
        );

        $campaignResponse = $this->actingAs($staff)->post(route('campaigns.store'), [
            'name' => 'Correo individual',
            'discount_percentage' => 20,
            'customers_file' => $csv,
        ]);

        $campaignResponse->assertSessionDoesntHaveErrors();
        $voucher = Voucher::query()->firstOrFail();

        $response = $this->actingAs($staff)->post(route('vouchers.email.send', $voucher));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Correo encolado para Ana.');
        Bus::assertDispatchedTimes(SendVoucherEmail::class, 1);
    }

    public function test_bulk_whatsapp_button_queues_one_job_per_voucher(): void
    {
        Bus::fake();
        config([
            'laravel-whatsapp.access_token' => 'test-token',
            'laravel-whatsapp.phone_number_id' => 'test-phone-id',
            'services.whatsapp.template_name' => 'voucher_flora',
        ]);

        $staff = User::factory()->create();
        $csv = UploadedFile::fake()->createWithContent(
            'clientes.csv',
            "nombre,telefono,email\nAna,5491112345678,ana@example.com\n",
        );

        $campaignResponse = $this->actingAs($staff)->post(route('campaigns.store'), [
            'name' => 'WhatsApp masivo',
            'discount_percentage' => 20,
            'customers_file' => $csv,
        ]);

        $campaignResponse->assertSessionDoesntHaveErrors();
        $campaign = VoucherCampaign::query()->firstOrFail();

        $response = $this->actingAs($staff)->post(route('campaigns.whatsapp.send', $campaign));

        $response->assertRedirect();
        $response->assertSessionHas('status', '1 mensajes de WhatsApp encolados para envío.');
        Bus::assertDispatchedTimes(SendVoucherWhatsApp::class, 1);
    }

    public function test_whatsapp_job_uses_approved_template_and_records_status(): void
    {
        config([
            'laravel-whatsapp.access_token' => 'test-token',
            'laravel-whatsapp.phone_number_id' => 'test-phone-id',
            'services.whatsapp.template_name' => 'voucher_flora',
        ]);

        WhatsApp::fake();

        $voucher = Voucher::factory()->create();
        $voucher->customer->phone = '5491112345678';
        $voucher->customer->save();

        (new SendVoucherWhatsApp($voucher->id))->handle();

        WhatsApp::assertTemplateSent('voucher_flora', '+5491112345678');
        $this->assertNotNull($voucher->fresh()->whatsapp_sent_at);
    }

    public function test_invalid_customer_email_does_not_create_a_campaign(): void
    {
        $staff = User::factory()->create();
        $csv = UploadedFile::fake()->createWithContent(
            'clientes.csv',
            "nombre,telefono,email\nAna Flores,5491112345678,no-es-un-correo\n",
        );

        $response = $this->actingAs($staff)->post(route('campaigns.store'), [
            'name' => 'Lista con correo inválido',
            'discount_percentage' => 20,
            'customers_file' => $csv,
        ]);

        $response->assertSessionHasErrors('customers_file');
        $this->assertDatabaseCount('voucher_campaigns', 0);
        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_invalid_csv_headers_do_not_create_a_campaign(): void
    {
        $staff = User::factory()->create();
        $csv = UploadedFile::fake()->createWithContent('clientes.csv', "correo,compra\na@example.com,3500\n");

        $response = $this->actingAs($staff)->post(route('campaigns.store'), [
            'name' => 'Lote inválido',
            'discount_percentage' => 20,
            'customers_file' => $csv,
        ]);

        $response->assertSessionHasErrors('customers_file');
        $this->assertDatabaseCount('voucher_campaigns', 0);
        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_guest_is_redirected_to_login_before_importing_a_campaign(): void
    {
        $response = $this->get(route('campaigns.create'));

        $response->assertRedirect('/login');
    }

    public function test_campaign_form_shows_csv_example_and_downloadable_template(): void
    {
        $staff = User::factory()->create();

        $response = $this->actingAs($staff)->get(route('campaigns.create'));

        $response->assertOk();
        $response->assertSee('nombre,telefono');
        $response->assertSee('email es opcional');
        $response->assertSee('plantilla-clientes.csv');
        $response->assertSee('5491112345678');
    }
}
