<x-modal id="bankModal" :title="__('Your bank account')" :action="route('operator.contracts.bank')">
    @php $bank = auth()->user()->tenant->settings['bank'] ?? []; @endphp
    <p class="small text-muted-2">{{ __('It is printed on the bill, so the company sends money straight to you. AaoChaleTaxi never touches this money.') }}</p>
    <x-input name="holder" :label="__('Name on the account')" :value="$bank['holder'] ?? auth()->user()->tenant->legal_name ?? auth()->user()->tenant->name" required maxlength="150" />
    <x-input name="bank_name" :label="__('Bank and branch')" :value="$bank['bank_name'] ?? null" required maxlength="100" :placeholder="__('e.g. State Bank of India, Waidhan')" />
    <x-input name="account" :label="__('Account number')" :value="$bank['account'] ?? null" required maxlength="24" inputmode="numeric" autocomplete="off" />
    <x-input name="account_confirmation" :label="__('Account number again')" :value="$bank['account'] ?? null" required maxlength="24" inputmode="numeric" autocomplete="off" />
    <x-input name="ifsc" label="IFSC" :value="$bank['ifsc'] ?? null" required maxlength="11" style="text-transform:uppercase" autocomplete="off" />
</x-modal>
