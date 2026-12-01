<div class="card lead-payment-form" id="ld-paybox-inner" @if(!$closed) hidden @endif>
    <div class="note n-ok">Lead is closed &mdash; record the payment or send a payment link.</div>
    <div class="g">
        <div class="fld">
            <label for="fu-service" class="req">Service</label>
            <select class="inp" aria-describedby="fu-service-error" id="fu-service" name="paymentType">
                <option value="">Select</option>
                @foreach($masterServices as $service)
                    <option value="{{ $service->id }}" data-amount="{{ $service->amount }}">{{ $service->name }}</option>
                @endforeach
            </select>
            <div class="err" id="fu-service-error" data-followup-error="paymentType"></div>
        </div>
        <div class="fld">
            <label for="fu-amount" class="req">Amount (&#8377;)</label>
            <input class="inp" aria-describedby="fu-amount-error" id="fu-amount" name="amount" type="number" step="1" readonly>
            <div class="err" id="fu-amount-error" data-followup-error="amount"></div>
        </div>
        <div class="fld">
            <label for="fu-discount">Discount (&#8377;)</label>
            <input class="inp" aria-describedby="fu-discount-error" id="fu-discount" name="discount" type="number" value="0" min="0" step="1">
            <div class="err" id="fu-discount-error" data-followup-error="discount"></div>
        </div>
        <div class="fld">
            <label for="fu-mode" class="req">Payment mode</label>
            <select class="inp" aria-describedby="fu-mode-error" id="fu-mode" name="paymentMode">
                <option value="">Select</option>
                <option value="Online">Payment link</option>
                <option value="Cash">Cash</option>
                <option value="COD">COD</option>
                <option value="Cheque">Cheque</option>
                <option value="Bank">Bank</option>
            </select>
            <div class="err" id="fu-mode-error" data-followup-error="paymentMode"></div>
        </div>
        <div class="fld" data-payment-details="remarks" hidden>
            <label for="fu-remarks" class="req">Payment details</label>
            <input class="inp" id="fu-remarks" name="paymentModeRemarks" aria-describedby="fu-remarks-error">
            <div class="err" id="fu-remarks-error" data-followup-error="paymentModeRemarks"></div>
        </div>
        <div class="fld" data-payment-details="bank" hidden>
            <label for="fu-bank" class="req">Bank name</label>
            <input class="inp" id="fu-bank" name="bankName" aria-describedby="fu-bank-error">
            <div class="err" id="fu-bank-error" data-followup-error="bankName"></div>
        </div>
        <div class="fld" data-payment-details="bank" hidden>
            <label for="fu-account" class="req">Account number</label>
            <input class="inp" id="fu-account" name="accountNo" aria-describedby="fu-account-error">
            <div class="err" id="fu-account-error" data-followup-error="accountNo"></div>
        </div>
        <div class="fld" data-payment-details="bank" hidden>
            <label for="fu-ifsc" class="req">IFSC code</label>
            <input class="inp" id="fu-ifsc" name="ifscCode" aria-describedby="fu-ifsc-error">
            <div class="err" id="fu-ifsc-error" data-followup-error="ifscCode"></div>
        </div>
    </div>
    <div class="hint" id="fu-via-hint" hidden>A payment link email is sent automatically. You can also copy the link or share it on WhatsApp once it is saved.</div>
</div>
