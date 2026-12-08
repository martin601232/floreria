<?php

namespace App\Http\Controllers;

use App\Jobs\SendVoucherEmail;
use App\Jobs\SendVoucherWhatsApp;
use App\Models\Customer;
use App\Models\Voucher;
use App\Models\VoucherCampaign;
use App\Services\VoucherQrCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class VoucherCampaignController extends Controller
{
    public function index(): View
    {
        $campaigns = VoucherCampaign::query()
            ->withCount([
                'vouchers',
                'vouchers as redeemed_vouchers_count' => fn (Builder $query) => $query->whereNotNull('redeemed_at'),
            ])
            ->latest('id')
            ->paginate(8);

        return view('campaigns.index', [
            'campaigns' => $campaigns,
            'totalVouchers' => Voucher::query()->count(),
            'redeemedVouchers' => Voucher::query()->whereNotNull('redeemed_at')->count(),
        ]);
    }

    public function create(): View
    {
        return view('campaigns.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'discount_percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'customers_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $customers = $this->parseCustomers($request->file('customers_file'));

        $campaign = DB::transaction(function () use ($data, $customers): VoucherCampaign {
            $campaign = VoucherCampaign::query()->create([
                'name' => $data['name'],
                'discount_percentage' => $data['discount_percentage'],
            ]);

            foreach ($customers as $customerData) {
                $customer = Customer::query()->firstOrNew(['phone' => $customerData['phone']]);
                $customer->name = $customerData['name'];

                if ($customerData['email'] !== null) {
                    $customer->email = $customerData['email'];
                }

                $customer->save();
                $token = Str::random(48);

                $campaign->vouchers()->create([
                    'customer_id' => $customer->id,
                    'token' => $token,
                    'token_hash' => hash('sha256', $token),
                ]);
            }

            return $campaign;
        });

        return to_route('campaigns.show', $campaign)
            ->with('status', count($customers).' vouchers generados.');
    }

    public function sendEmails(VoucherCampaign $campaign): RedirectResponse
    {
        if (config('mail.default') !== 'smtp') {
            return back()->withErrors([
                'email' => 'Configurá Proton Mail Bridge en el transport SMTP antes de enviar el lote.',
            ]);
        }

        $voucherIds = $campaign->vouchers()
            ->whereNull('email_sent_at')
            ->whereHas('customer', fn (Builder $query) => $query->whereNotNull('email'))
            ->pluck('id');

        if ($voucherIds->isEmpty()) {
            return back()->with('status', 'No quedan vouchers con correo pendientes de envío.');
        }

        foreach ($voucherIds as $voucherId) {
            SendVoucherEmail::dispatch($voucherId)->afterCommit();
        }

        return back()->with('status', $voucherIds->count().' correos encolados para envío.');
    }

    public function sendVoucherEmail(Voucher $voucher): RedirectResponse
    {
        if (config('mail.default') !== 'smtp') {
            return back()->withErrors([
                'email' => 'Configurá el transport SMTP antes de enviar el correo.',
            ]);
        }

        if ($voucher->customer->email === null) {
            return back()->withErrors([
                'email' => 'Este cliente no tiene correo configurado.',
            ]);
        }

        if ($voucher->email_sent_at !== null) {
            return back()->with('status', 'Este voucher ya fue enviado por correo.');
        }

        SendVoucherEmail::dispatch($voucher->id)->afterCommit();

        return back()->with('status', 'Correo encolado para '.$voucher->customer->name.'.');
    }

    public function sendVoucherWhatsApp(Voucher $voucher): RedirectResponse
    {
        if (! $this->whatsappIsConfigured()) {
            return back()->withErrors([
                'whatsapp' => 'Configurá WHATSAPP_ACCESS_TOKEN, WHATSAPP_PHONE_NUMBER_ID y WHATSAPP_TEMPLATE_NAME.',
            ]);
        }

        if ($voucher->whatsapp_sent_at !== null) {
            return back()->with('status', 'Este voucher ya fue enviado por WhatsApp.');
        }

        SendVoucherWhatsApp::dispatch($voucher->id)->afterCommit();

        return back()->with('status', 'Mensaje de WhatsApp encolado para '.$voucher->customer->name.'.');
    }

    public function sendWhatsApp(VoucherCampaign $campaign): RedirectResponse
    {
        if (! $this->whatsappIsConfigured()) {
            return back()->withErrors([
                'whatsapp' => 'Configurá WHATSAPP_ACCESS_TOKEN, WHATSAPP_PHONE_NUMBER_ID y WHATSAPP_TEMPLATE_NAME.',
            ]);
        }

        $voucherIds = $campaign->vouchers()
            ->whereNull('whatsapp_sent_at')
            ->pluck('id');

        if ($voucherIds->isEmpty()) {
            return back()->with('status', 'No quedan vouchers pendientes de envío por WhatsApp.');
        }

        foreach ($voucherIds as $voucherId) {
            SendVoucherWhatsApp::dispatch($voucherId)->afterCommit();
        }

        return back()->with('status', $voucherIds->count().' mensajes de WhatsApp encolados para envío.');
    }

    private function whatsappIsConfigured(): bool
    {
        return config('laravel-whatsapp.access_token') !== null
            && config('laravel-whatsapp.phone_number_id') !== null
            && (string) config('services.whatsapp.template_name') !== '';
    }

    public function show(VoucherCampaign $campaign, VoucherQrCode $qrCode): View
    {
        $vouchers = $campaign->vouchers()
            ->with('customer')
            ->orderBy('id')
            ->paginate(24);

        $vouchers->getCollection()->each(function (Voucher $voucher) use ($qrCode, $campaign): void {
            $url = route('vouchers.scan', ['code' => $voucher->public_id]);
            $voucher->qr_code = $qrCode->dataUri($voucher->public_id);
            $message = 'Hola '.$voucher->customer->name.', te compartimos tu voucher de '
            .$campaign->discount_percentage.'% de descuento: '.$url;
            $voucher->whatsapp_url = 'https://wa.me/'.$voucher->customer->phone.'?text='.urlencode($message);
            $voucher->email_url = $voucher->customer->email === null
                ? null
                : 'mailto:'.$voucher->customer->email.'?'.http_build_query([
                    'subject' => 'Tu voucher de Flora',
                    'body' => 'Hola '.$voucher->customer->name.",\n\nTe compartimos tu voucher de "
                        .$campaign->discount_percentage."% de descuento.\n\nPodés verlo y usarlo acá: ".$url,
                ]);
        });

        $unsentEmailCount = $campaign->vouchers()
            ->whereNull('email_sent_at')
            ->whereHas('customer', fn (Builder $query) => $query->whereNotNull('email'))
            ->count();

        $sentEmailCount = $campaign->vouchers()
            ->whereNotNull('email_sent_at')
            ->count();

        $unsentWhatsappCount = $campaign->vouchers()
            ->whereNull('whatsapp_sent_at')
            ->count();

        $sentWhatsappCount = $campaign->vouchers()
            ->whereNotNull('whatsapp_sent_at')
            ->count();

        return view('campaigns.show', compact(
            'campaign',
            'vouchers',
            'unsentEmailCount',
            'sentEmailCount',
            'unsentWhatsappCount',
            'sentWhatsappCount',
        ));
    }

    /** @return array<int, array{name: string, phone: string, email: ?string}> */
    private function parseCustomers(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'customers_file' => 'No se pudo leer el archivo CSV.',
            ]);
        }

        try {
            $firstLine = fgets($handle);

            if ($firstLine === false) {
                throw ValidationException::withMessages([
                    'customers_file' => 'El archivo CSV está vacío.',
                ]);
            }

            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            $headers = array_map(
                fn (string $header): string => Str::of(trim($header, "\xEF\xBB\xBF \t\n\r\0\x0B"))
                    ->ascii()
                    ->lower()
                    ->replaceMatches('/[^a-z0-9]+/', '_')
                    ->trim('_')
                    ->toString(),
                str_getcsv($firstLine, $delimiter, '"', ''),
            );
            $nameIndex = $this->findHeaderIndex($headers, ['name', 'nombre', 'cliente']);
            $phoneIndex = $this->findHeaderIndex($headers, ['phone', 'telefono', 'celular', 'whatsapp']);
            $emailIndex = $this->findHeaderIndex($headers, ['email', 'correo', 'e_mail', 'mail']);

            if ($nameIndex === false || $phoneIndex === false) {
                throw ValidationException::withMessages([
                    'customers_file' => 'El CSV debe incluir columnas de nombre y teléfono.',
                ]);
            }

            $customers = [];
            $rowNumber = 1;

            while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                $rowNumber++;

                if (count($row) <= max($nameIndex, $phoneIndex)) {
                    continue;
                }

                $name = trim((string) $row[$nameIndex]);
                $phone = preg_replace('/\D+/', '', (string) $row[$phoneIndex]);
                $email = $emailIndex !== false ? trim((string) ($row[$emailIndex] ?? '')) : '';
                $email = $email === '' ? null : $email;

                if ($name === '' && ($phone === '' || $phone === null)) {
                    continue;
                }

                if ($name === '' || $phone === null || strlen($phone) < 8 || strlen($phone) > 15) {
                    throw ValidationException::withMessages([
                        'customers_file' => 'Revisa la fila '.$rowNumber.': cada cliente necesita nombre y un teléfono de 8 a 15 dígitos.',
                    ]);
                }

                if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    throw ValidationException::withMessages([
                        'customers_file' => 'Revisa el correo de la fila '.$rowNumber.' del archivo CSV.',
                    ]);
                }

                $existingEmail = $customers[$phone]['email'] ?? null;
                $customers[$phone] = [
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email ?? $existingEmail,
                ];

                if (count($customers) > 5000) {
                    throw ValidationException::withMessages([
                        'customers_file' => 'Un lote admite hasta 5.000 clientes.',
                    ]);
                }
            }

            if ($customers === []) {
                throw ValidationException::withMessages([
                    'customers_file' => 'El archivo no contiene clientes para importar.',
                ]);
            }

            return array_values($customers);
        } finally {
            fclose($handle);
        }
    }

    /** @param array<int, string> $headers */
    private function findHeaderIndex(array $headers, array $aliases): int|false
    {
        foreach ($headers as $index => $header) {
            if (in_array($header, $aliases, true)) {
                return $index;
            }
        }

        return false;
    }
}
