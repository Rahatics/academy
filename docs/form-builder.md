# Admin Form Builder

## Overview
The Admin Form Builder allows administrators to design and persist dynamic form field definitions (stored as JSON) for use elsewhere in the application. Each `Form` record has a `fields` JSON column (cast to array in the `Form` model) that stores an ordered list of field configuration objects.

Typical field object shape:
```json
{
  "type": "text",          // input, textarea, select, radio, checkbox, etc.
  "name": "full_name",     // machine name / input name attribute
  "label": "Full Name",    // human-readable label
  "placeholder": "Your full name",
  "required": true,
  "options": ["A", "B"]    // only for option-based inputs
}
```

## Routes
Route names use the `admin.forms.*` namespace (see `route-fixes.md` for naming rationale):
```
GET  admin/forms/{form}/builder     -> admin.forms.builder
POST admin/forms/{form}/update-fields -> admin.forms.update-fields
```
The POST endpoint expects a JSON body (or form-urlencoded) with:
```
fields: [ { ...field objects... } ]
```

## Persistence Logic
Controller: `App\Http\Controllers\Admin\FormController@updateFields`
- Validates that `fields` is an array (each element is a plain associative array)
- Persists directly to the `fields` JSON column
- Returns JSON: `{ success: true }` on success

Model: `App\Models\Form` casts `fields` to `array` so retrieval returns a PHP array automatically.

## Recent Bug & Fix (2025-10-08)
### Symptom
Admins saw a Bengali alert: “ফর্ম সংরক্ষণ করতে সমস্যা হয়েছে” (“There was a problem saving the form”) even though the server endpoint was functioning and tests passed.

### Root Cause
The builder page JavaScript had duplicate chained `.then(response => response.json())` calls on the same fetch promise. This attempted to parse the response body twice, causing a runtime error. The catch block then triggered the generic failure alert, misleading the user into thinking the save failed.

### Original Problematic Pattern (simplified)
```js
fetch(saveUrl, { /* ... */ })
  .then(res => res.json())
  .then(data => { /* ... */ })
  .then(res => res.json()) // ❌ second parse attempt -> error
  .catch(() => showError());
```

### Fixed Pattern
```js
fetch(saveUrl, {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
  body: JSON.stringify({ fields })
})
  .then(async (res) => {
    if (!res.ok) {
      let message = 'Save failed';
      try {
        const errJson = await res.json();
        message = errJson.message || message;
      } catch(_) {}
      throw new Error(message);
    }
    return res.json();
  })
  .then(data => {
    if (data.success) {
      showAlert('success', 'Fields saved successfully');
    } else {
      throw new Error(data.message || 'Unknown error');
    }
  })
  .catch(err => {
    showAlert('danger', 'ফর্ম সংরক্ষণ করতে সমস্যা হয়েছে: ' + err.message);
  });
```

### Benefits of the Fix
- Eliminates duplicate body parsing
- Surfaces server-side validation or error messages when available
- Provides a clearer, actionable error to the user
- Prevents false-negative UI alerts when the database write actually succeeded

## Testing
Feature test: `tests/Feature/FormBuilderUpdateFieldsTest.php`
- Creates a `Form` model
- Posts a sample fields array to `admin.forms.update-fields`
- Asserts HTTP 200 and that fields are persisted

Run (filtered):
```
php artisan test --filter=FormBuilderUpdateFieldsTest
```

## Error Handling Strategy
1. Network / fetch failure -> catch block -> Bengali alert with JavaScript error message appended
2. Non-2xx response -> attempt to parse JSON and extract `message`; falls back to generic phrase
3. JSON body malformed on server -> Laravel validation triggers 422; UI shows parsed message if present

## Data Integrity Notes
- Order preservation is implicit (array index order maintained)
- Adding, removing, or reordering fields on the client must re-send the entire array; partial patching not yet implemented
- Consider adding a `version` or `updated_by` meta field in future for audit trails

## Security Considerations
- Field definitions are administrative; ensure these routes are protected once authentication/authorization is added
- Sanitization occurs when fields are rendered publicly—avoid directly echoing arbitrary labels/options without escaping in future dynamic renderers

## Future Enhancements
1. Drag-and-drop reordering with a lightweight library
2. Field-level validation schema (e.g., min/max length) extension
3. Soft delete / field history (maintain previous definitions)
4. Preview mode switching between desktop & mobile
5. Versioning with rollback capability

## Bangla Summary (বাংলা সারাংশ)
ফর্ম বিল্ডারের সেভ বাটনে চাপ দিলে অনেক সময় “ফর্ম সংরক্ষণ করতে সমস্যা হয়েছে” মেসেজ দেখাচ্ছিল, অথচ ডাটাবেজে তথ্য ঠিকই সংরক্ষণ হচ্ছিল। কারণ: জাভাস্ক্রিপ্ট কোডে একই `fetch` রেসপন্সকে দুইবার `response.json()` দিয়ে পার্স করার চেষ্টা করা হচ্ছিল, ফলে রানটাইম এরর হয়ে ক্যাচ ব্লকে গিয়ে সেই ভুল বার্তা দেখাচ্ছিল। এখন কোড একবারই রেসপন্স পার্স করে এবং যদি সার্ভারে কোনো সমস্যা থাকে তবে সেটির বার্তা দেখায়। এতে ভুয়া (false) এরর এলার্ট আর আসে না এবং ব্যবহারযোগ্য ত্রুটি বার্তা পাওয়া যায়।

## Last Updated
2025-10-08 (Form builder save logic fix)

---
## Location Dropdown Loading Issue (Bangla Note)
ঠিকানা নির্বাচনের ড্রপডাউন (বিভাগ / জেলা / উপজেলা) কাজ না করার মূল কারণ ছিল `locations.json` ফাইল লোড করার পাথ অনির্ভুল ভাবে নির্ধারণ এবং প্রত্যেক রিকোয়েস্টে পুনরায় ফাইল পড়া। সমাধান:
1. Controller এ এখন `base_path('locations.json')`, `public_path('locations.json')` ইত্যাদি সম্ভাব্য একাধিক পাথ লুপ করে প্রথম অস্তিত্বশীল ফাইলটি বেছে নিচ্ছে।
2. ফলাফল ১২ ঘণ্টার জন্য ক্যাশ করা হচ্ছে (`form_divisions_data`) — এতে পারফরম্যান্স ভালো এবং অপ্রয়োজনীয় ডিস্ক I/O কম।
3. JSON ভ্যালিড না হলে বা `divisions` কী না থাকলে নিরাপদে খালি অ্যারে রিটার্ন করে এবং লগে পরিষ্কার বার্তা লেখা হয়।

এই পরিবর্তনের ফলে Dropdown এখন ধারাবাহিকভাবে লোড হচ্ছে এবং প্রয়োজনে শুধু ক্যাশ ক্লিয়ার করলেই (যেমন: `php artisan cache:clear`) আপডেটেড লোকেশন ডেটা পাওয়া যাবে।
