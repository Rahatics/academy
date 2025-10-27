# Route Naming Fixes

## Issue
There were route naming conflicts between public and admin form routes, causing errors like:
- `Route [forms.create] not defined`
- `Route [forms.index] not defined`

## Root Cause
Both public and admin form routes were using the same route names, causing conflicts when the route cache was built.

## Solution
Renamed all admin form routes with an `admin.` prefix to avoid conflicts:

### Before (conflicting names):
```
forms.index
forms.create
forms.store
forms.show
forms.edit
forms.update
forms.destroy
forms.builder
forms.update-fields
```

### After (fixed names):
```
admin.forms.index
admin.forms.create
admin.forms.store
admin.forms.show
admin.forms.edit
admin.forms.update
admin.forms.destroy
admin.forms.builder
admin.forms.update-fields
```

## Files Updated

1. **routes/web.php**:
   - Changed `Route::resource('/admin/forms', \App\Http\Controllers\Admin\FormController::class)`
   - To: `Route::resource('/admin/forms', \App\Http\Controllers\Admin\FormController::class)->names([...])`

2. **resources/views/admin/layouts/app.blade.php**:
   - Changed `route('forms.index')` to `route('admin.forms.index')`

3. **resources/views/admin/forms/index.blade.php**:
   - Changed `route('forms.create')` to `route('admin.forms.create')`
   - Changed `route('forms.show', $form)` to `route('admin.forms.show', $form)`
   - Changed `route('forms.builder', $form)` to `route('admin.forms.builder', $form)`
   - Changed `route('forms.edit', $form)` to `route('admin.forms.edit', $form)`
   - Changed `route('forms.destroy', $form)` to `route('admin.forms.destroy', $form)`

4. **resources/views/admin/forms/builder.blade.php**:
   - Changed `route('forms.index')` to `route('admin.forms.index')`
   - Changed `route('forms.update-fields', $form)` to `route('admin.forms.update-fields', $form)`

5. **resources/views/admin/forms/create.blade.php**:
   - Changed `route('forms.index')` to `route('admin.forms.index')`
   - Changed `route('forms.store')` to `route('admin.forms.store')`

6. **resources/views/admin/forms/edit.blade.php**:
   - Changed `route('forms.index')` to `route('admin.forms.index')`
   - Changed `route('forms.update', $form)` to `route('admin.forms.update', $form)`

7. **resources/views/admin/forms/show.blade.php**:
   - Changed `route('forms.index')` to `route('admin.forms.index')`
   - Changed `route('forms.edit', $form)` to `route('admin.forms.edit', $form)`
   - Changed `route('forms.destroy', $form)` to `route('admin.forms.destroy', $form)`

## Verification
- All routes now have unique names
- Route cache builds successfully
- All tests pass
- Admin panel functions correctly