<div class="form-grid">
    <div class="field">
        <label for="sender">الجهة المرسلة <span class="required">*</span></label>
        <input id="sender" name="sender" value="{{ old('sender', $detail->sender ?? '') }}" maxlength="255" placeholder="اسم الجهة التي أرسلت الطلب" required autofocus>
    </div>
    <div class="field"><label for="reference_number">الرقم المرجعي للمعاملة</label><input id="reference_number" name="reference_number" value="{{ old('reference_number', $detail->reference_number ?? '') }}" maxlength="100" placeholder="رقم الكتاب أو الطلب (اختياري)"><div class="help">يسهّل الرجوع للمعاملة والبحث عنها لاحقاً.</div></div>
    <div class="field">
        <label for="request_type">نوع العائدية <span class="required">*</span></label>
        <select id="request_type" name="request_type" required>
            <option value="">اختر نوع العائدية</option>
            @foreach(\App\Models\Details::REQUEST_TYPES as $type)<option value="{{ $type }}" @selected(old('request_type', $detail->request_type ?? '') === $type)>{{ $type }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="category">تصنيف المركبة <span class="required">*</span></label>
        <select id="category" name="category" required>
            <option value="">اختر التصنيف</option>
            @foreach(\App\Models\Details::CATEGORIES as $category)<option value="{{ $category }}" @selected(old('category', $detail->category ?? '') === $category)>{{ $category === 'امنية' ? 'أمنية' : $category }}</option>@endforeach
        </select>
    </div>
    <div class="field {{ isset($detail) ? '' : 'full' }}">
        <label for="plate_number">رقم اللوحة أو الهيكل</label>
        <input id="plate_number" name="plate_number" value="{{ old('plate_number', $detail->plate_number ?? '') }}" maxlength="50" placeholder="مثال: 012345" dir="auto">
        <div class="help">أدخل الرقم كما هو، بما في ذلك الأصفار في بدايته.</div>
    </div>
    @isset($detail)
        <div class="field"><label for="date">تاريخ العائدية <span class="required">*</span></label><input id="date" type="date" name="date" value="{{ old('date', $detail->date->format('Y-m-d')) }}" required></div>
    @endisset
    <fieldset class="field full" style="border:0;padding:0;margin:0">
        <legend class="field-label">حالة العائدية <span class="required">*</span></legend>
        <div class="radio-group">@foreach(\App\Models\Details::STATUSES as $status)<label class="radio-option"><input type="radio" name="status" value="{{ $status }}" @checked(old('status', $detail->status ?? '') === $status) required>{{ $status }}</label>@endforeach</div>
    </fieldset>
    <div class="field full"><label for="notes">ملاحظات إضافية</label><textarea id="notes" name="notes" rows="4" maxlength="10000" placeholder="أي تفاصيل تساعد في متابعة العائدية…">{{ old('notes', $detail->notes ?? '') }}</textarea></div>
</div>
