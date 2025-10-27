<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Form;
use App\Models\Subject;
use Illuminate\Support\Facades\Auth;

class FormController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $forms = Form::with('admin')->orderBy('created_at', 'desc')->paginate(10);
        return view('admin.forms.index', compact('forms'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.forms.create');
    }

    /**
     * Show the form builder interface.
     *
     * @param  \App\Models\Form  $form
     * @return \Illuminate\Http\Response
     */
    public function builder(Form $form)
    {
        $subjects = Subject::where('is_active', true)->orderBy('id')->get(['id','name','code']);
        return view('admin.forms.builder', compact('form','subjects'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive'
        ]);

        $form = new Form();
        $form->name = $request->name;
        $form->description = $request->description;
        $form->status = $request->status;
        $form->created_by = Auth::id();
        $form->save();

        return redirect()->route('admin.forms.index')->with('success', 'ফর্ম সফলভাবে তৈরি করা হয়েছে।');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Form $form)
    {
        return view('admin.forms.show', compact('form'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Form $form)
    {
        return view('admin.forms.edit', compact('form'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Form $form)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive'
        ]);

        $form->name = $request->name;
        $form->description = $request->description;
        $form->status = $request->status;
        $form->save();

        return redirect()->route('admin.forms.index')->with('success', 'ফর্ম সফলভাবে আপডেট করা হয়েছে।');
    }

    /**
     * Update form fields in the form builder.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Form  $form
     * @return \Illuminate\Http\Response
     */
    public function updateFields(Request $request, Form $form)
    {
        $request->validate([
            'fields' => 'required|array'
        ]);

        // Update form name and description if provided
        if ($request->has('name')) {
            $form->name = $request->name;
        }

        if ($request->has('description')) {
            $form->description = $request->description;
        }

        $fieldsPayload = $request->fields;
        // Normalize and stamp explicit order indices so frontend reordering is preserved deterministically
        if(isset($fieldsPayload['elements']) && is_array($fieldsPayload['elements'])) {
            $normalized = [];
            $i = 0;
            foreach($fieldsPayload['elements'] as $el) {
                if(!is_array($el)) { continue; }
                $el['order'] = $i; // assign stable order integer
                $normalized[] = $el;
                $i++;
            }
            $fieldsPayload['elements'] = $normalized; // reindex numerically
        }
        $form->fields = $fieldsPayload;
        $form->save();

        return response()->json(['success' => true, 'message' => 'ফর্ম ফিল্ডগুলো সফলভাবে আপডেট করা হয়েছে।']);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Form $form)
    {
        $form->delete();
        return redirect()->route('admin.forms.index')->with('success', 'ফর্ম সফলভাবে মুছে ফেলা হয়েছে।');
    }
}
