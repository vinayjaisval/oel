<?php

namespace App\Http\Controllers;

use App\Models\{
    Country,
    EducationLane,
    Faq,
    Intrested,
    MasterService,
    Program,
    Province,
    Source,
    Specialisations,
    SubService,
    VasService,
    VisaDocument,
    VisaSubDocument,
    VisaType,
    LeadQuality
};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Validator;
use DB;

class OtherMasterDataController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function specializations(Request $request)
    {
        $query = Specialisations::query();
        if ($request->filled('name')) {
            $query->where('name', 'like', '%'.$request->name.'%');
        }
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $size = (int) $request->query('per_page', 25);
        $specilization = $query->paginate(in_array($size, [25, 50, 100], true) ? $size : 25);
        return view('admin.othermaster.specializations.index', compact('specilization', 'counts'));
    }

    private function specializationData(Request $request, $id = null)
    {
        return $request->validate([
            'name' => ['bail', 'required', 'string', 'min:2', 'max:60', function ($attribute, $value, $fail) use ($id) {
                $matches = Specialisations::whereRaw('LOWER(name) = LOWER(?)', [$value]);
                if ($id !== null) {
                    $matches->where('id', '!=', $id);
                }
                if ($matches->exists()) {
                    $fail('This specialization name is already in use.');
                }
            }],
            'status' => ['required', 'in:0,1'],
        ]);
    }

    public function specializations_create()
    {
        return view('admin.othermaster.specializations.create');
    }
    public function specializations_store(Request $request)
    {
        $input = $this->specializationData($request);
        $input['created_by'] = auth()->user()->id;
        $input['updated_by'] = auth()->user()->id;
        Specialisations::create($input);
        return redirect()->route('specilization')
            ->with('success', 'Specialization created successfully.');
    }
    public function specializations_edit($id)
    {
        $specialization = Specialisations::findOrFail($id);
        return view('admin.othermaster.specializations.edit', compact('specialization'));
    }

    public function specializations_update(Request $request, $id)
    {
        $specialization = Specialisations::findOrFail($id);
        if ($request->expectsJson() && $request->boolean('_status_only')) {
            $specialization->update($request->validate(['status' => 'required|in:0,1']));
            return response()->json(['status' => $specialization->status]);
        }
        $specialization->update($this->specializationData($request, $specialization->id));
        return redirect()->route('specilization')
            ->with('success', 'Specialization updated successfully');
    }

    public function specializations_delete(Request $request)
    {
        $specialization = Specialisations::find($request->id);
        $specialization->delete();
        return redirect()->route('specilization')
            ->with('success', 'Specialization deleted successfully');
    }

    // source
    public function source(Request $request)
    {
        $query = Source::query();
        if ($request->filled('name')) {
            $query->where('name', 'like', '%'.$request->name.'%');
        }
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $size = (int) $request->query('per_page', 25);
        $source = $query->orderBy('id')->paginate(in_array($size, [25, 50, 100], true) ? $size : 25);
        return view('admin.othermaster.source.index', compact('source', 'counts'));
    }

    private function sourceData(Request $request)
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:233'],
            'status' => ['required', 'in:0,1'],
        ]);
    }

    public function source_create()
    {
        return view('admin.othermaster.source.create');
    }
    public function source_store(Request $request)
    {
        $input = $this->sourceData($request);
        $input['created_by'] = auth()->user()->id;
        $input['updated_by'] = auth()->user()->id;
        Source::create($input);
        return redirect()->route('source')
            ->with('success', 'Specialization created successfully.');
    }
    public function source_edit($id)
    {
        $source = Source::findOrFail($id);
        return view('admin.othermaster.source.edit', compact('source'));
    }

    public function source_update(Request $request, $id)
    {
        $source = Source::findOrFail($id);
        if ($request->expectsJson() && $request->boolean('_status_only')) {
            $source->update($request->validate(['status' => 'required|in:0,1']));
            return response()->json(['status' => $source->status]);
        }
        $source->update($this->sourceData($request));
        return redirect()->route('source')
            ->with('success', 'Specialization updated successfully');
    }

    public function source_delete($id)
    {
        $source = Source::findOrFail($id);
        $source->delete();
        return redirect()->route('source')
            ->with('success', 'Specialization deleted successfully');
    }

    // lead quality


    public function lead_quality(Request $request)
    {
        $source=LeadQuality::when($request->name, function ($query) use ($request) {
            $query->where('name', 'like', '%'.$request->name.'%');
        })
        ->when($request->status, function ($query) use ($request) {
            $query->where('status', $request->status);
        })
        ->paginate(12);
        return view('admin.othermaster.lead-quality.index',compact('source'));
    }

    public function lead_quality_create()
    {
        return view('admin.othermaster.lead-quality.create');
    }
    public function lead_quality_store(Request $request)
    {
        // dd($request->all());
        $request->validate([
            'name' => 'required|max:233',
            'status'=>'required'
        ]);
        $input = $request->except('_token');
        $input['created_by'] = auth()->user()->id;
        $input['updated_by'] = auth()->user()->id;
        LeadQuality::create($input);
        return redirect()->route('lead_quality')
            ->with('success', 'LeadQuality created successfully.');
    }
    public function lead_quality_edit($id)
    {
        $source = LeadQuality::find($id);
        return view('admin.othermaster.lead-quality.edit', compact('source'));
    }

    public function lead_quality_update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'status'=>'required'
        ]);
        $source = LeadQuality::find($id);
        $source->name = $request->name;

        $source->status_one = $request->status_one;
        $source->status_to = $request->status_to;
        $source->status_three = $request->status_three;
        $source->status_four = $request->status_four;

        $source->status = $request->status;
        $source->save();
        return redirect()->route('lead_quality')
            ->with('success', 'LeadQuality updated successfully');
    }

    public function lead_quality_delete(Request $request)
    {
        $source = LeadQuality::find($request->id);
        $source->delete();
        return redirect()->route('lead_quality')
            ->with('success', 'Lead Quality deleted successfully');
    }



    // interested
    public function interested(Request $request)
    {
        $interested=Intrested::when($request->name, function ($query) use ($request) {
            $query->where('name', 'like', '%'.$request->name.'%');
        })
        ->when($request->status, function ($query) use ($request) {
            $query->where('status', $request->status);
        })
        ->paginate(12);
        return view('admin.othermaster.interested.index',compact('interested'));
    }

    public function interested_create()
    {
        return view('admin.othermaster.interested.create');
    }
    public function interested_store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:233',
            'status'=>'required'
        ]);
        $input = $request->except('_token');
        $input['created_by'] = auth()->user()->id;
        $input['updated_by'] = auth()->user()->id;
        Intrested::create($input);
        return redirect()->route('interested')
            ->with('success', 'Interested created successfully.');
    }
    public function interested_edit($id)
    {
        $interested = Intrested::find($id);
        return view('admin.othermaster.interested.edit', compact('interested'));
    }

    public function interested_update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'status'=>'required'
        ]);
        $interested = Intrested::find($id);
        $interested->name = $request->name;
        $interested->status = $request->status;
        $interested->save();
        return redirect()->route('interested')
            ->with('success', 'Intrested updated successfully');
    }

    public function interested_delete(Request $request)
    {
        $interested = Intrested::find($request->id);
        $interested->delete();
        return redirect()->route('interested')
            ->with('success', 'interested deleted successfully');
    }


    // country

     public function country(Request $request)
     {
         $country=Country::when($request->name, function ($query) use ($request) {
             $query->where('name', 'like', '%'.$request->name.'%');
         })
         ->when($request->status, function ($query) use ($request) {
             $query->where('status', $request->status);
         })
         ->paginate(12);
         return view('admin.othermaster.country.index',compact('country'));
     }
     public function country_create()
     {
         return view('admin.othermaster.country.create');
     }
     public function country_store(Request $request)
     {
         $request->validate([
             'name' => 'required|max:233',
             'country_code'=>'required|numeric|max:2552'
         ]);
         $input = $request->except('_token');
         $input['slug'] = Str::slug($request->name);
         Country::create($input);
         Cache::forget('programs_page_countries');
         return redirect()->route('country')
             ->with('success', 'country created successfully.');
     }
     public function country_edit($id)
     {
         $country = Country::find($id);
         return view('admin.othermaster.country.edit', compact('country'));
     }
     public function country_update(Request $request, $id)
     {
         $input = $request->except('_token');
         $input['slug'] = Str::slug($request->name);
         $country = Country::find($id);
         $country->update($input);
         Cache::forget('programs_page_countries');
         return redirect()->route('country')
             ->with('success', 'Country updated successfully');
     }
     public function country_delete(Request $request)
     {
         $country = Country::find($request->id);
         if ($country) {
             $country->delete();
             Cache::forget('programs_page_countries');
             return redirect()->route('country')
                 ->with('success', 'country deleted successfully');
         } else {
             return redirect()->route('country')
                 ->with('error', 'country not found');
         }
     }

     public function updateCountryStatus(Request $request)
     {
    //   dd($request->all());
        DB::table('country')->where('id',$request->id)->update(['is_active' => $request->status]);
        Cache::forget('programs_page_countries');
        return response()->json(['message' => 'Status updated successfully']);
     }

    //  province
     public function province(Request $request)
     {

   $province = Province::with('country')
    ->when($request->name, function ($query) use ($request) {
        $query->where('name', 'like', '%'.$request->name.'%');
    })
    ->when($request->country_id, function ($query) use ($request) {
        $query->where('country_id', $request->country_id); // ✅ FIX
    })
    ->paginate(12);

         
         $country =Country::where('is_active',1)->get();
         return view('admin.othermaster.province.index',compact('province','country'));
     }
     public function province_create()
     {
         $country =Country::where('is_active',1)->get();
         return view('admin.othermaster.province.create',compact('country'));
     }
     public function province_store(Request $request)
     {
         $request->validate([
             'name' => 'required|max:233',
             'country_id'=>'required'
         ]);
         $input = $request->except('_token');
         Province::create($input);
         return redirect()->route('province')
             ->with('success', 'Province created successfully.');
     }
     public function province_edit($id)
     {
         $province = Province::find($id);
         $country =Country::where('is_active',1)->get();
         return view('admin.othermaster.province.edit', compact('province','country'));
     }
     public function province_update(Request $request, $id)
     {
         $input = $request->except('_token');
         $province = Province::find($id);
         $province->update($input);
         return redirect()->route('province')
             ->with('success', 'Province updated successfully');
     }
     public function province_delete(Request $request)
     {
         $province = Province::find($request->id);
         if($province){
             $province->delete();
             return redirect()->route('province')
                 ->with('success', 'province deleted successfully');
         }
         return redirect()->route('province')
             ->with('error', 'province not found');
     }

    //  visa type
       public function visa_type(Request $request)
       {
           $visa_type=VisaType::when($request->name, function ($query) use ($request) {
                          $query->where('name', 'like', '%'.$request->name.'%');
                      })
           ->paginate(12);
           return view('admin.othermaster.visa-type.index',compact('visa_type'));
       }
       public function visa_type_create()
       {
           return view('admin.othermaster.visa-type.create');
       }
       public function visa_type_store(Request $request)
       {
           $request->validate([
               'name' => 'required|max:233',
           ]);
           $input = $request->except('_token');
           VisaType::create($input);
           return redirect()->route('visa-type')
               ->with('success', 'Visa Type created successfully.');
       }
       public function visa_type_edit($id)
       {
           $visa_type = VisaType::find($id);
           return view('admin.othermaster.visa-type.edit', compact('visa_type'));
       }
       public function visa_type_update(Request $request, $id)
       {
           $input = $request->except('_token');
           $visa_type = VisaType::find($id);
           $visa_type->update($input);
           return redirect()->route('visa-type')
               ->with('success', 'Visa Type updated successfully');
       }
       public function visa_type_delete(Request $request)
       {
           if ($visa_type = VisaType::find($request->id)) {
               $visa_type->delete();
               return redirect()->route('visa-type')
                   ->with('success', 'Visa Type deleted successfully');
           } else {
               return redirect()->route('visa-type')
                   ->with('error', 'Visa Type not found');
           }
       }

    //    faq
    public function faq(Request $request)
    {
        $faq=Faq::when($request->faq_question, function ($query) use ($request) {
                       $query->where('faq_question', 'like', '%'.$request->faq_question.'%');
                   })
        ->paginate(12);
        return view('admin.othermaster.faq.index',compact('faq'));
    }
    public function faq_create()
    {
        return view('admin.othermaster.faq.create');
    }
    public function faq_store(Request $request)
    {
        $request->validate([
            'faq_question' => 'required',
            'faq_answer' => 'required',
            'status'=>'required'
        ]);
        $input = $request->except('_token');
        Faq::create($input);
        return redirect()->route('faq')
            ->with('success', 'Faq created successfully.');
    }
    public function faq_edit($id)
    {
        $faq = Faq::find($id);
        return view('admin.othermaster.faq.edit', compact('faq'));
    }
    public function faq_update(Request $request, $id)
    {
        $input = $request->except('_token');
        $faq = Faq::find($id);
        $faq->update($input);
        return redirect()->route('faq')
            ->with('success', 'faq updated successfully');
    }
    public function faq_delete(Request $request)
    {
        if(Faq::find($request->id))
        {
            $faq = Faq::find($request->id);
            $faq->delete();
            return redirect()->route('faq')
                ->with('success', 'Faq deleted successfully');
        }
        else
        {
            return redirect()->route('faq')
                ->with('error', 'Faq not found');
        }
    }
      //    vas service
      public function vas_service(Request $request)
      {
          $vas_service=VasService::when($request->title, function ($query) use ($request) {
                         $query->where('title', 'like', '%'.$request->title.'%');
                     })
          ->paginate(12);
          return view('admin.othermaster.vas-services.index',compact('vas_service'));
      }
      public function vas_service_create()
      {
          return view('admin.othermaster.vas-services.create');
      }
      public function vas_service_store(Request $request)
      {
          $request->validate([
              'title' => 'required',
              'icon_file' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
              'content' => 'required',
              'order' => 'required',
          ]);
          $input = $request->except('_token');
          if ($request->hasFile('icon_file')) {
              $image = $request->file('icon_file');
              $name = time().'.'.$image->getClientOriginalExtension();
              $destinationPath = public_path('/imagesapi');
              $image->move($destinationPath, $name);
              $input['icon_file'] = $name;
          }
          VasService::create($input);
          return redirect()->route('vas-service')
              ->with('success', 'Vas Services created successfully.');
      }
      public function vas_service_edit($id)
      {
          $vas_service = VasService::findOrFail($id);
          return view('admin.othermaster.vas-services.edit', compact('vas_service'));
      }
      public function vas_service_update(Request $request, $id)
      {
          $input = $request->except('_token');
          $vas_service = VasService::find($id);
          if ($request->hasFile('icon_file')) {
              $image = $request->file('icon_file');
              $name = time().'.'.$image->getClientOriginalExtension();
              $destinationPath = public_path('/imagesapi');
              $image->move($destinationPath, $name);
              $input['icon_file'] = $name;
          }
          $vas_service->update($input);
          return redirect()->route('vas-service')
              ->with('success', 'Vas Services updated successfully.');
      }
      public function vas_service_delete(Request $request)
      {
          $vas_service = VasService::find($request->id);
          if ($vas_service) {
              $vas_service->delete();
              return redirect()->route('vas-service')
                  ->with('success', 'Vas Services deleted successfully');
          } else {
              return redirect()->route('vas-service')
                  ->with('success', 'Vas Services not found');
          }
      }


      public function education_lane(Request $request)
      {
          $education_lane=EducationLane::when($request->name, function ($query) use ($request) {
                         $query->where('name', 'like', '%'.$request->name.'%');
                     })
          ->paginate(12);
          return view('admin.othermaster.education-lane.index',compact('education_lane'));
      }
      public function education_lane_create()
      {
          return view('admin.othermaster.education-lane.create');
      }
      public function education_lane_store(Request $request)
      {
          $request->validate([
              'name' => 'required',
              'details' => 'required',
          ]);
          $input = $request->except('_token');
          EducationLane::create($input);
          return redirect()->route('education-lane')
              ->with('success', 'Education lane created successfully.');
      }
      public function education_lane_edit($id)
      {
          $education_lane = EducationLane::find($id);
          return view('admin.othermaster.education-lane.edit', compact('education_lane'));
      }
      public function education_lane_update(Request $request, $id)
      {
          $input = $request->except('_token');
          $education_lane = EducationLane::find($id);
          $education_lane->update($input);
          return redirect()->route('education-lane')
              ->with('success', 'Education updated successfully');
      }
      public function education_lane_delete(Request $request)
      {
          $education_lane = EducationLane::find($request->id);
          if($education_lane){
              $education_lane->delete();
              return redirect()->route('education-lane')
                  ->with('success', 'Education lane deleted successfully');
          }else{
              return redirect()->route('education-lane')
                  ->with('error', 'Education lane not found');
          }
      }

    //  Visa Document type
      public function visa_document_type(Request $request)
      {
        $visa_document_type=VisaDocument::when($request->name, function ($query) use ($request) {
                    $query->where('name', 'like', '%'.$request->name.'%');
                })
                ->latest()->paginate(12);
          return view('admin.othermaster.visa-document.index',compact('visa_document_type'));
      }
      public function visa_document_type_create()
      {
          return view('admin.othermaster.visa-document.create');
      }
      public function visa_document_type_store(Request $request)
      {
          $request->validate([
              'name' => 'required|max:200',
              'status' => 'required',
          ]);
          $input = $request->except('_token');
          VisaDocument::create($input);
          return redirect()->route('visa-document-type')
              ->with('success', 'Visa Document Type created successfully.');
      }
      public function visa_document_type_edit($id)
      {
          $visa_document_type = VisaDocument::find($id);
          return view('admin.othermaster.visa-document.edit', compact('visa_document_type'));
      }
      public function visa_document_type_update(Request $request, $id)
      {
          $input = $request->except('_token');
          $visa_document_type = VisaDocument::find($id);
          $visa_document_type->update($input);
          return redirect()->route('visa-document-type')
              ->with('success', 'Visa Document Type updated successfully');
      }
      public function visa_document_type_delete(Request $request)
      {
          $visa_document_type = VisaDocument::find($request->id);
          if($visa_document_type){
              $visa_document_type->delete();
              return redirect()->route('visa-document-type')
                  ->with('success', 'Visa Document Type deleted successfully');
          }else{
              return redirect()->route('visa-document-type')
                  ->with('error', 'Visa Document Type not found');
          }
      }


    public function visa_sub_document_type(Request $request)
{
    $query = VisaSubDocument::with('visa_documents');

    // ✅ Name filter (title / name column)
    if ($request->name) {
        $query->where('name', 'like', '%' . $request->name . '%');
    }

    // ✅ Visa Document filter (existing)
    if ($request->visa_document_id) {
        $query->where('visa_document_id', $request->visa_document_id);
    }

    // ✅ (Optional) relation se bhi search karna ho
    if ($request->name) {
        $query->orWhereHas('visa_documents', function ($q) use ($request) {
            $q->where('name', 'like', '%' . $request->name . '%');
        });
    }

    $visa_sub_document_type = $query->latest()
        ->paginate(12)
        ->withQueryString();

    return view('admin.othermaster.visa-sub-document.index', compact('visa_sub_document_type'));
}

      public function visa_sub_document_type_create()
      {
          $visa_documents =VisaDocument::get();
          return view('admin.othermaster.visa-sub-document.create',compact('visa_documents'));
      }

      public function visa_sub_document_type_store(Request $request)
      {
          $request->validate([
              'visa_document_id' => 'required',
              'name' => 'required|max:200',
              'status' => 'required',
          ]);
          $input = $request->except('_token');
          VisaSubDocument::create($input);
          return redirect()->route('visa-sub-document-type')
              ->with('success', 'Visa Sub Document Type created successfully.');
      }
      public function visa_sub_document_type_edit($id)
      {
          $visa_sub_document_type = VisaSubDocument::find($id);
          $visa_documents =VisaDocument::get();
          return view('admin.othermaster.visa-sub-document.edit', compact('visa_sub_document_type','visa_documents'));
      }
      public function visa_sub_document_type_update(Request $request, $id)
      {
          $input = $request->except('_token');
          $visa_sub_document_type = VisaSubDocument::find($id);
          $visa_sub_document_type->update($input);
          return redirect()->route('visa-sub-document-type')
              ->with('success', 'Visa Sub Document Type updated successfully');
      }
      public function visa_sub_document_type_delete(Request $request)
      {
          if ($visa_sub_document_type = VisaSubDocument::find($request->id)) {
              $visa_sub_document_type->delete();
              return redirect()->route('visa-sub-document-type')
                  ->with('success', 'Visa Sub Document Type deleted successfully');
          } else {
              return redirect()->route('visa-sub-document-type')
                  ->with('error', 'Visa Sub Document Type not found');
          }
      }

      public function master_service_create()
      {
          return view('admin.othermaster.master-service.create');
      }
      public function master_service_store(Request $request)
      {
          $validatedData = $request->validate([
              'name' => 'required',
              'status' => 'required',
              'amount' => 'required',
          ]);

          $master_service = new MasterService;
          $master_service->name = $request->name;
          $master_service->status = $request->status;
          $master_service->amount = $request->amount;
          $master_service->save();
          return redirect()->route('master_service')->with('success','Data Created Successfully');
      }
      public function master_service_edit($id)
      {
          $master_service = MasterService::find($id);
          if (!$master_service) {
              return redirect()->route('master_service')->with('error','Data Not Found');
          }
          return view('admin.othermaster.master-service.edit', compact('master_service'));
      }
      public function master_service_update(Request $request,$id)
      {
          $validatedData = $request->validate([
              'name' => 'required',
              'status' => 'required',
              'amount' => 'required',
          ]);

          $master_service = MasterService::find($id);
          $master_service->name = $request->name;
          $master_service->status = $request->status;
          $master_service->amount = $request->amount;
          $master_service->save();
          return redirect()->route('master_service')->with('success','Data Updated Successfully');
      }
      public function master_service_delete($id)
      {
          $master_service = MasterService::find($id);
          if (!$master_service) {
              return redirect()->route('master_service')->with('error','Data Not Found');
          }
          $subservice = SubService::where('master_service_id',$id)->first();
          if ($subservice) {
              return redirect()->route('master_service')->with('error','You can not delete this service because it has subservices');
          }
          $master_service->delete();
          return redirect()->route('master_service')->with('success','Data Deleted Successfully');
      }

      public function master_service(Request $request)
      {
          $master_service = MasterService::paginate(12);
          if ($request->name) {
              $master_service = MasterService::where('name', 'LIKE', "%{$request->name}%")->paginate(12);
          }
          return view('admin.othermaster.master-service.index', compact('master_service'));
      }

      public function sub_service(Request $request, $id = null)
      {
          if ($id) {
              $subservice = SubService::where('master_service_id', $id);
          } else {
              $subservice = SubService::with('master_service');
          }

          if ($request->name) {
              $subservice = $subservice->where('name', 'LIKE', "%{$request->name}%");
          }

          $subservice = $subservice->paginate(10);
          $master_service = MasterService::all();
          return view('admin.othermaster.subservice.index', compact('subservice', 'master_service'));
      }

      public function sub_service_create()
      {
          $master_service = MasterService::where('status', 1)->get();
          return view('admin.othermaster.subservice.create', compact('master_service'));
      }

      public function sub_service_edit($id)
      {
          $subservice = SubService::find($id);
          $master_service = MasterService::where('status', 1)->get();
          return view('admin.othermaster.subservice.edit', compact('subservice', 'master_service'));
      }

      public function sub_service_delete($id)
      {
          $subservice = SubService::find($id);
          if ($subservice) {
              $subservice->delete();
              return redirect()->route('sub_service')->with('success','Data Deleted Successfully');
          } else {
              return redirect()->route('sub_service')->with('error','Data Not Found');
          }
      }

      public function sub_service_update(Request $request, $id)
      {
          $validatedData = $request->validate([
              'master_service_id' => 'required',
              'name' => 'required',
              'status' => 'required',
          ]);

          $subservice = SubService::find($id);
          $subservice->master_service_id = $request->master_service_id;
          $subservice->name = $request->name;
          $subservice->status = $request->status;
          $subservice->save();
          return redirect()->route('sub_service')->with('success','Data Updated Successfully');
      }

      public function sub_service_store(Request $request)
      {
          $request->validate([
              'master_service_id' => 'required',
              'name' => 'required',
              'status' => 'required',
          ]);

          SubService::create([
              'master_service_id' => $request->master_service_id,
              'name' => $request->name,
              'status' => $request->status,
          ]);
          return redirect()->route('sub_service')->with('success','Data Created Successfully');
      }

      public function get_sub_service(Request $request)
      {
          $subservice = SubService::where('master_service_id', $request->master_service_id)->get();
          $amount =MasterService::find($request->master_service_id)->amount;
          return response()->json(['subservice' => $subservice, 'amount' => $amount]);
      }


      public function get_app_fee(Request $request)
      {
          // Fetch the program record based on the provided `pro_id`
          $profee = Program::where('id', $request->pro_id)->first();
      


          //$program_data = Program::with('university_name')->where('is_approved', 1)->select('id', 'name', 'currency', 'application_fee')->where('id', $request->pro_id)->first();
          $program_data = Program::with('university_name')->where('is_approved', 1)->select('id', 'name', 'currency', 'application_fee')->where('id', $request->pro_id)->first();
       
          $freecurrencyapi = new \FreeCurrencyApi\FreeCurrencyApi\FreeCurrencyApiClient('fca_live_mt9NJ25AtC6V2SEojGBNmlM01WMMdmOUyJOctMzI');
          $rates = $freecurrencyapi->latest([
              'base_currency' => $program_data->currency,
              'symbols' => 'INR',
              'amount' => $profee->application_fee,
          ]);

          
          $currency = $rates['data']['INR'];
          // Check if a program is found
          if ($profee) {
              // Return the `application_fee` in the response
              return response()->json([
                  'status' => 'success',
                  'application_fee' =>   round($currency * $profee->application_fee, 2),
              ]);
          } else {
              // Return an error response if no program is found
              return response()->json([
                  'status' => 'error',
                  'message' => 'Program not found'
              ], 404);
          }
      }
      



    

}
