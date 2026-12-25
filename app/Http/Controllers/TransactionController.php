<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Transaction;
use App\Support\Access;
use App\Support\Finance;
use App\Support\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        if ($r = $this->holdingRedirect()) {
            return $r;
        }
        $q = $this->filtered($request);
        $sum = (clone $q)->toBase()->selectRaw("sum(case when type = 'in' and status = 'approved' then amount else 0 end) as tin, sum(case when type = 'out' and status = 'approved' then amount else 0 end) as tout, count(*) as n")
            ->first();
        $transactions = $q->with(['cashAccount', 'toCashAccount', 'account', 'creator'])
            ->orderByDesc('date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('transactions.index', $this->filterData() + [
            'transactions' => $transactions,
            'sum' => $sum,
            'title' => 'Daftar Transaksi',
            'mode' => 'all',
        ]);
    }

    public function approvals(Request $request)
    {
        abort_unless(Access::canApproveAny(), 403);
        $request->merge(['status' => 'submitted']);
        $transactions = $this->filtered($request)->with(['cashAccount', 'toCashAccount', 'account', 'creator'])
            ->orderBy('date')->orderBy('id')->paginate(50)->withQueryString();

        return view('transactions.index', $this->filterData() + [
            'transactions' => $transactions,
            'sum' => null,
            'title' => 'Persetujuan Transaksi',
            'mode' => 'approval',
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->with(['cashAccount', 'toCashAccount', 'account', 'division', 'creator'])->orderBy('date')->orderBy('id')->get();
        $company = Access::company();
        $name = 'transaksi-'.$company->code.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'No. Bukti', 'Jenis', 'Rekening', 'Ke Rekening', 'Akun', 'Uraian', 'Pihak', 'Referensi', 'Pusat Biaya', 'Masuk', 'Keluar', 'Status', 'Dicatat oleh'], ';');
            foreach ($rows as $t) {
                fputcsv($out, [
                    $t->date->format('Y-m-d'), $t->number, Options::TX_TYPE[$t->type], $t->cashAccount?->name, $t->toCashAccount?->name,
                    $t->account?->label(), $t->description, $t->counterparty, $t->reference, $t->division?->name,
                    $t->type === 'in' ? $t->amount : '', $t->type !== 'in' ? $t->amount : '', Options::TX_STATUS[$t->status], $t->creator?->name,
                ], ';');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request)
    {
        abort_unless(Access::canCreateTx(), 403);
        $type = in_array($request->query('type'), ['in', 'out', 'transfer'], true) ? $request->query('type') : 'out';
        $tx = new Transaction(['type' => $type, 'date' => now(), 'cash_account_id' => $request->query('cash_account_id')]);

        return view('transactions.form', $this->formData($tx));
    }

    public function store(Request $request)
    {
        abort_unless(Access::canCreateTx(), 403);
        $data = $this->validated($request);
        $company = Access::company();
        $user = $request->user();
        $data['company_id'] = $company->id;
        $data['created_by'] = $user->id;
        $data['number'] = Transaction::nextNumber($company, $data['type'], $data['date']);
        if ($request->input('save_as') === 'draft') {
            $data['status'] = 'draft';
        } elseif ($user->allows('trx.approve')) {
            $data += ['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()];
        } else {
            $data['status'] = 'submitted';
        }
        $tx = Transaction::create($data);
        $this->storeAttachment($request, $tx);

        $msg = 'Transaksi '.$tx->number.($tx->status === 'approved' ? ' dicatat & disetujui.' : ($tx->status === 'draft' ? ' disimpan sebagai draf.' : ' dicatat, menunggu persetujuan.'));
        if ($request->boolean('again')) {
            return redirect()->route('transactions.create', ['type' => $tx->type, 'cash_account_id' => $tx->cash_account_id])->with('success', $msg);
        }

        return redirect()->route('transactions.show', $tx)->with('success', $msg);
    }

    public function show(Transaction $transaction)
    {
        abort_unless(Access::canViewTx($transaction), 404);
        $transaction->load(['cashAccount', 'toCashAccount', 'account', 'division', 'creator', 'approver', 'company']);

        return view('transactions.show', [
            't' => $transaction,
            'closed' => Finance::isClosed($transaction->company_id, $transaction->date),
        ]);
    }

    public function print(Transaction $transaction)
    {
        abort_unless(Access::canViewTx($transaction), 404);
        $transaction->load(['cashAccount', 'toCashAccount', 'account', 'division', 'creator', 'approver', 'company']);

        return view('transactions.print', ['t' => $transaction]);
    }

    public function edit(Transaction $transaction)
    {
        abort_unless(Access::canEditTx($transaction), 403);

        return view('transactions.form', $this->formData($transaction));
    }

    public function update(Request $request, Transaction $transaction)
    {
        abort_unless(Access::canEditTx($transaction), 403);
        $data = $this->validated($request, $transaction);
        $user = $request->user();
        // Nomor bukti tetap; bila jenis berubah, buat nomor baru agar prefiks sesuai.
        if ($data['type'] !== $transaction->type) {
            $data['number'] = Transaction::nextNumber(Access::company(), $data['type'], $data['date']);
        }
        if ($request->input('save_as') === 'draft' && $transaction->status !== 'approved') {
            $data['status'] = 'draft';
        } elseif ($user->allows('trx.approve')) {
            $data += ['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now(), 'note' => null];
        } else {
            $data += ['status' => 'submitted', 'note' => null];
        }
        $transaction->update($data);
        $this->storeAttachment($request, $transaction);

        return redirect()->route('transactions.show', $transaction)->with('success', 'Transaksi diperbarui.');
    }

    public function destroy(Transaction $transaction)
    {
        abort_unless(Access::canDeleteTx($transaction), 403);
        if ($transaction->attachment_path) {
            Storage::disk('local')->delete($transaction->attachment_path);
        }
        $transaction->delete();

        return redirect()->route('transactions.index')->with('success', 'Transaksi '.$transaction->number.' dihapus.');
    }

    /** Setujui / tolak satu transaksi. */
    public function decide(Request $request, Transaction $transaction)
    {
        abort_unless(Access::canApproveTx($transaction), 403);
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'required_if:action,reject', 'string', 'max:1000'],
        ], ['note.required_if' => 'Alasan penolakan wajib diisi.']);
        $transaction->update($data['action'] === 'approve'
            ? ['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now(), 'note' => $data['note'] ?? null]
            : ['status' => 'rejected', 'approved_by' => $request->user()->id, 'approved_at' => now(), 'note' => $data['note']]);

        return back()->with('success', 'Transaksi '.$transaction->number.($data['action'] === 'approve' ? ' disetujui.' : ' ditolak.'));
    }

    public function bulkApprove(Request $request)
    {
        abort_unless(Access::canApproveAny(), 403);
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['string', 'ulid']])['ids'];
        $n = 0;
        foreach (Access::transactionsQuery()->whereIn('id', $ids)->where('status', 'submitted')->get() as $t) {
            if (Access::canApproveTx($t)) {
                $t->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
                $n++;
            }
        }

        return back()->with('success', $n.' transaksi disetujui.');
    }

    public function attachment(Transaction $transaction)
    {
        abort_unless(Access::canViewTx($transaction) && $transaction->attachment_path && Storage::disk('local')->exists($transaction->attachment_path), 404);

        return Storage::disk('local')->response($transaction->attachment_path, $transaction->attachment_name);
    }

    // ------------------------------------------------------------------

    protected function filtered(Request $request)
    {
        $q = Access::transactionsQuery();
        $from = $request->input('from');
        $to = $request->input('to');
        if ($from) {
            $q->whereDate('date', '>=', Carbon::parse($from)->toDateString());
        }
        if ($to) {
            $q->whereDate('date', '<=', Carbon::parse($to)->toDateString());
        }
        foreach (['type', 'status', 'account_id', 'division_id'] as $f) {
            if ($v = $request->input($f)) {
                $q->where($f, $v);
            }
        }
        if ($c = $request->input('cash_account_id')) {
            $q->where(fn ($w) => $w->where('cash_account_id', $c)->orWhere('to_cash_account_id', $c));
        }
        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->where('number', 'like', "%$s%")->orWhere('description', 'like', "%$s%")
                ->orWhere('counterparty', 'like', "%$s%")->orWhere('reference', 'like', "%$s%"));
        }

        return $q;
    }

    protected function filterData(): array
    {
        return [
            'cashAccounts' => CashAccount::where('company_id', Access::companyId())->orderBy('code')->get(),
            'accounts' => Account::where('is_header', false)->where('is_cash', false)->orderBy('code')->get(),
            'divisions' => \App\Models\Division::where('company_id', Access::companyId())->orderBy('name')->get(),
        ];
    }

    protected function formData(Transaction $tx): array
    {
        return [
            'tx' => $tx,
            'cashAccounts' => CashAccount::where('company_id', Access::companyId())->where('is_active', true)->orderBy('code')->get(),
            'accounts' => Account::postable()->where('is_cash', false)->where('is_intercompany', false)->orderBy('code')->get()->groupBy('type'),
            'divisions' => \App\Models\Division::where('company_id', Access::companyId())->where('is_active', true)->orderBy('name')->get(),
            'lastClosed' => Finance::lastClosed(Access::companyId()),
        ];
    }

    protected function validated(Request $request, ?Transaction $tx = null): array
    {
        $cid = Access::companyId();
        $type = $request->input('type');
        $data = $request->validate([
            'type' => ['required', Rule::in(['in', 'out', 'transfer'])],
            'date' => ['required', 'date', 'before_or_equal:'.now()->addDays(31)->toDateString()],
            'cash_account_id' => ['required', Rule::exists('cash_accounts', 'id')->where('company_id', $cid)],
            'to_cash_account_id' => [Rule::requiredIf($type === 'transfer'), 'nullable', 'different:cash_account_id', Rule::exists('cash_accounts', 'id')->where('company_id', $cid)],
            // v3: akun lawan boleh akun neraca (mis. pinjaman, modal, pembelian aset), tapi bukan akun induk/kas/afiliasi.
            'account_id' => [Rule::requiredIf($type !== 'transfer'), 'nullable', Rule::exists('accounts', 'id')
                ->where('is_active', true)->where('is_header', false)->where('is_cash', false)->where('is_intercompany', false)
                ->whereIn('type', $type === 'in' ? ['income', 'asset', 'liability', 'equity'] : ['expense', 'asset', 'liability', 'equity'])],
            'division_id' => ['nullable', Rule::exists('divisions', 'id')->where('company_id', $cid)],
            'amount' => ['required'],
            'description' => ['required', 'string', 'max:255'],
            'counterparty' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', Rule::in(array_keys(Options::PAYMENT_METHOD))],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'to_cash_account_id.required' => 'Pilih rekening tujuan untuk pindah buku.',
            'to_cash_account_id.different' => 'Rekening tujuan harus berbeda dengan rekening asal.',
            'account_id.required' => 'Pilih akun / kategori transaksi.',
            'account_id.exists' => 'Akun tidak sesuai dengan jenis transaksi.',
        ]);
        // "1.250.000" / "1250000" / "1.250.000,50" -> 1250000.50
        $raw = trim((string) $data['amount']);
        $amount = preg_match('/^\d+\.\d{1,2}$/', $raw) ? (float) $raw : (float) str_replace(',', '.', str_replace(['.', ' ', 'Rp'], '', $raw));
        if ($amount <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Nominal harus lebih dari 0.']);
        }
        $data['amount'] = round($amount, 2);
        if (Finance::isClosed($cid, $data['date'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['date' => 'Tanggal '.Carbon::parse($data['date'])->translatedFormat('d F Y').' sudah tutup buku.']);
        }
        if ($type === 'transfer') {
            $data['account_id'] = null;
        } else {
            $data['to_cash_account_id'] = null;
        }
        unset($data['attachment']);

        return $data;
    }

    protected function storeAttachment(Request $request, Transaction $tx): void
    {
        if ($request->hasFile('attachment')) {
            if ($tx->attachment_path) {
                Storage::disk('local')->delete($tx->attachment_path);
            }
            $f = $request->file('attachment');
            $tx->update([
                'attachment_path' => $f->store('bukti/'.$tx->company_id.'/'.$tx->date->format('Y/m'), 'local'),
                'attachment_name' => $f->getClientOriginalName(),
            ]);
        } elseif ($request->boolean('remove_attachment') && $tx->attachment_path) {
            Storage::disk('local')->delete($tx->attachment_path);
            $tx->update(['attachment_path' => null, 'attachment_name' => null]);
        }
    }
}
