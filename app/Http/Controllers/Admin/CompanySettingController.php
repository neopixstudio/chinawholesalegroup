<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Support\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanySettingController extends SettingsPageController
{
    protected function page(): array
    {
        return [
            'title' => 'Company profile',
            'subtitle' => 'The legal business details printed on invoices, compliance documents, and used for tax and share calculations.',
            'endpoint' => '/admin/company',
        ];
    }

    protected function values(): array
    {
        return Company::all();
    }

    protected function sections(): array
    {
        return [
            'Legal entity & RJSC' => [
                ['company_legal_name', 'Registered name', 'text', ['nullable', 'string', 'max:255']],
                ['company_trade_name', 'Trading name', 'text', ['nullable', 'string', 'max:255'], 'The brand customers see, if different'],
                ['company_type', 'Company type', 'text', ['nullable', 'string', 'max:100'], 'e.g. Private Limited Company, Sole proprietorship'],
                ['company_country', 'Country of registration', 'text', ['nullable', 'string', 'max:100']],
                ['company_address', 'Registered address', 'textarea', ['nullable', 'string', 'max:1000']],
                ['company_registration_no', 'Certificate of Incorporation registration no. (RJSC)', 'text', ['nullable', 'string', 'max:100'], 'Incorporation registration number from RJSC'],
                ['company_incorporation_file', 'Certificate of Incorporation (Scanned File)', 'file', ['nullable'], 'Scanned incorporation certificate from RJSC (PDF, JPG, PNG)'],
            ],
            'Licences & Identifiers' => [
                ['company_trade_license', 'Trade licence no.', 'text', ['nullable', 'string', 'max:100'], 'Trade license from City Corporation / Union Parishad'],
                ['company_trade_license_file', 'Trade licence (Scanned File)', 'file', ['nullable'], 'Scanned trade license document'],
                ['company_tin', 'Company e-TIN', 'text', ['nullable', 'string', 'max:50'], 'Taxpayer Identification Number; printed on invoices'],
                ['company_tin_file', 'Company e-TIN certificate (Scanned File)', 'file', ['nullable'], 'Scanned company e-TIN certificate'],
                ['company_bin', 'VAT BIN', 'text', ['nullable', 'string', 'max:50'], '13-digit Business Identification Number; printed on invoices'],
                ['company_bin_file', 'VAT BIN certificate (Scanned File)', 'file', ['nullable'], 'Scanned 13-digit VAT registration / BIN certificate'],
                ['company_duns', 'DUNS Number', 'text', ['nullable', 'string', 'max:50'], '9-digit Dun & Bradstreet D-U-N-S business identification number'],
                ['company_duns_file', 'DUNS Certificate / Report (Scanned File)', 'file', ['nullable'], 'Scanned D-U-N-S verification certificate or profile report'],
                ['company_iso', 'ISO Certification', 'text', ['nullable', 'string', 'max:100'], 'e.g. ISO 9001:2015, ISO 27001:2022'],
                ['company_iso_file', 'ISO Certificate (Scanned File)', 'file', ['nullable'], 'Scanned ISO audit / accreditation certificate'],
                ['company_irc', 'Import Registration Certificate (IRC)', 'text', ['nullable', 'string', 'max:100']],
                ['company_irc_file', 'IRC Document (Scanned File)', 'file', ['nullable'], 'Scanned Import Registration Certificate'],
                ['company_erc', 'Export Registration Certificate (ERC)', 'text', ['nullable', 'string', 'max:100'], 'Needed when selling to other countries'],
                ['company_erc_file', 'ERC Document (Scanned File)', 'file', ['nullable'], 'Scanned Export Registration Certificate'],
            ],
            'Directors' => [
                ['company_directors_nid_file', 'NID of Directors (Scanned File)', 'file', ['nullable'], 'Upload scanned National ID cards / smart cards of directors (PDF, JPG, PNG)'],
                ['company_directors_tin_file', 'e-TIN of Directors (Scanned File)', 'file', ['nullable'], 'Upload scanned personal e-TIN certificates of directors (PDF, JPG, PNG)'],
                ['company_directors_photos_file', 'Passport size photos of Directors', 'file', ['nullable'], 'Upload passport size photograph(s) or director image archive'],
                ['company_directors_nid', 'Director NID & Identity Notes', 'textarea', ['nullable', 'string', 'max:2000'], 'Director NID numbers, Smart Card IDs, or reference notes'],
                ['company_directors_tin', 'Director e-TIN Notes', 'textarea', ['nullable', 'string', 'max:2000'], 'Director individual Taxpayer Identification Numbers (e-TIN)'],
                ['company_directors_images', 'Photo / Document Reference Notes', 'textarea', ['nullable', 'string', 'max:2000'], 'Director photo reference notes or archive remarks'],
            ],
            'Bank Account & Purposes' => [
                ['company_bank_name', 'Bank name', 'text', ['nullable', 'string', 'max:100'], 'e.g. Dutch-Bangla Bank, City Bank, Eastern Bank, Standard Chartered'],
                ['company_bank_account_name', 'Account name (Beneficiary)', 'text', ['nullable', 'string', 'max:255'], 'Official legal account title'],
                ['company_bank_account_no', 'Account number', 'text', ['nullable', 'string', 'max:100']],
                ['company_bank_branch', 'Branch name', 'text', ['nullable', 'string', 'max:255']],
                ['company_bank_routing_no', 'Routing number', 'text', ['nullable', 'string', 'max:50'], '9-digit BEFTN / RTGS routing number'],
                ['company_bank_swift', 'SWIFT / BIC code', 'text', ['nullable', 'string', 'max:50'], '8 or 11 character SWIFT code for international wires'],
                ['company_bank_cheque_file', 'Bank Cheque Leaf / Account Certificate (Scanned File)', 'file', ['nullable'], 'Scanned cheque leaf or official bank account certificate/statement'],
                ['company_bank_purposes', 'Bank account infos and purposes', 'textarea', ['nullable', 'string', 'max:2000'], 'Specific purpose(s) of this account: e.g. LC opening & China supplier settlements, B2B customer payments, duty & tax remittances, operations'],
            ],
            'Capital & Tax' => [
                ['company_fiscal_year_start', 'Fiscal year starts (MM-DD)', 'text', ['required', 'regex:/^\d{2}-\d{2}$/'], 'Bangladesh: 07-01 (July – June)'],
                ['company_authorized_capital', 'Authorised capital (৳)', 'number', ['required', 'numeric', 'min:0']],
                ['company_share_face_value', 'Share face value (৳)', 'number', ['required', 'numeric', 'gt:0'], 'Share issues above this go to share premium'],
                ['tax_corporate_rate', 'Corporate income tax (%)', 'number', ['required', 'numeric', 'min:0', 'max:100'], 'Used for the income tax estimate in the Tax Summary'],
                ['tax_dividend_withholding', 'Tax withheld on dividends (%)', 'number', ['required', 'numeric', 'min:0', 'max:100']],
                ['tax_vat_rate', 'Standard VAT (%)', 'number', ['required', 'numeric', 'min:0', 'max:100'], 'Set the rate charged at checkout under Marketing → Taxes'],
            ],
            'Legal Documents' => [
                ['company_moa_aoa', 'Memorandum & Articles of Association (MOA / AOA)', 'richtext', ['nullable', 'string'], 'Certified MOA & AOA full text, clauses, objectives, and articles of association'],
                ['company_moa_aoa_file', 'Certified MOA / AOA (Scanned File)', 'file', ['nullable'], 'Upload official certified copy of MOA / AOA with RJSC seal (PDF)'],
                ['company_form_xii', 'Form XII (Particulars of Directors)', 'richtext', ['nullable', 'string'], 'RJSC Form XII particulars, director list, appointment dates, and filing details'],
                ['company_form_xii_file', 'RJSC Form XII (Scanned File)', 'file', ['nullable'], 'Upload official certified Form XII with RJSC filing receipt/seal (PDF)'],
                ['company_bank_resolution', 'Resolution of Banking Account Open', 'richtext', ['nullable', 'string'], 'Board resolution text, meeting number, date, and authorized signatories for bank operations'],
                ['company_bank_resolution_file', 'Board Resolution (Scanned File)', 'file', ['nullable'], 'Upload signed board resolution on company letterhead (PDF, JPG)'],
            ],
        ];
    }

    public function downloadFile(Request $request, string $key)
    {
        // Only the document fields of this page, never an arbitrary setting.
        $documentKeys = collect($this->sections())->flatten(1)->filter(fn ($field) => ($field[2] ?? null) === 'file')->pluck(0);
        abort_unless($documentKeys->contains($key), 404);

        $path = Setting::get($key);
        $disk = $path ? self::documentDisk($path) : null;
        if (!$path || !Storage::disk($disk)->exists($path)) {
            abort(404, 'Scanned document file not found.');
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $cleanName = str_replace(['company_', '_file'], '', $key);
        $cleanName = ucwords(str_replace('_', ' ', $cleanName));
        $company = Company::all();
        $companyName = !empty($company['company_legal_name']) ? $company['company_legal_name'] : (!empty($company['company_trade_name']) ? $company['company_trade_name'] : 'Company');
        $safeName = str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9_ -]/', '', "{$companyName}_{$cleanName}"));
        $downloadFilename = $safeName . ($extension ? '.' . $extension : '');

        return $request->boolean('inline')
            ? Storage::disk($disk)->response($path, $downloadFilename, ['X-Content-Type-Options' => 'nosniff'])
            : Storage::disk($disk)->download($path, $downloadFilename);
    }

    public function exportDocument(Request $request)
    {
        $key = (string) $request->query('doc');
        $format = (string) $request->query('format', 'docx');

        $allowed = [
            'company_moa_aoa' => 'Memorandum & Articles of Association (MOA / AOA)',
            'company_form_xii' => 'Form XII (Particulars of Directors)',
            'company_bank_resolution' => 'Resolution of Banking Account Open',
        ];

        abort_unless(isset($allowed[$key]), 404);

        $title = $allowed[$key];
        $content = Setting::get($key, '');
        $company = Company::all();
        $companyName = !empty($company['company_legal_name']) ? $company['company_legal_name'] : (!empty($company['company_trade_name']) ? $company['company_trade_name'] : 'Company');

        if ($format === 'docx') {
            $html = view('admin.company.document-export', [
                'title' => $title,
                'content' => $content,
                'company' => $company,
                'companyName' => $companyName,
                'autoPrint' => false,
            ])->render();

            $filename = str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9 ]/', '', $title)) . '.doc';

            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-word',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        return view('admin.company.document-export', [
            'title' => $title,
            'content' => $content,
            'company' => $company,
            'companyName' => $companyName,
            'autoPrint' => true,
        ]);
    }
}
