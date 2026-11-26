<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Drug;
use App\Models\Drug_category;
use App\Models\Pharmacy;
use App\Models\Pharmacy_drug;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    // get owner
    public function getPharmacyOwner($pharmacyId): JsonResponse
    {

        $owner=DB::table('users')->where('pharmacy_id','like', $pharmacyId)
            ->where('is_admin','like',true)->get();
            if (count($owner)>0)
            {
                return response()->json(['message' => 'the owner gets successfully', 'owner' => $owner], 200);
            }
            else
                return response()->json(['message' => 'this pharmacy does not have owner'], 404);
    }
    //إضافة مورد
    public function addSupplier(Request $request,$companyId): JsonResponse
    {
        $request -> validate([
            'name' => 'required',
            'phone' => 'required',
            'address' => 'required',
            'email' => ['required','email',Rule::unique('suppliers')],
            'photo' => ['required','image','mimes:jpeg,png,bmp,jpg,gif,svg'],
          //  'company_id' => 'required',
        ]);
        $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
        $request->photo->move(public_path('uploads'),$imageName);
        $path = "/uploads/$imageName";

        $supplier = new Supplier([
            'name' => $request->name,
            'phone' => $request->phone,
            'address' => $request->address,
            'email' => $request->email,
            'photo' => $path,
            'company_id' =>$companyId,
        ]);
        $supplier->save();
        $supplier ->refresh();

        return Response()->json(['message' => 'supplier added successfully','supplier'=>$supplier],200);
    }
    // تعديل مورد
    public function editSupplier(Request $request,$companyId): JsonResponse
    {
        $request -> validate([
            'id'=>'required',
            'name' => 'required',
            'phone' => 'required',
            'address' => 'required',
            'email' => ['required','email',Rule::unique('suppliers')->ignore($request['id'])],
            'photo'=>['required','image','mimes:jpeg,png,bmp,jpg,gif,svg'],
            //'company_id' => 'required',
        ]);
        if ($request->hasFile('photo')) {
            $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
            $request->photo->move(public_path('uploads'), $imageName);
            $path = "/uploads/$imageName";
            $supplier['photo'] = $path;
        }
        $supplier = Supplier::all()->find($request['id']);

        if ($supplier != null) {
            $supplier->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'address' => $request->address,
                'email' => $request->email,
                 //'photo' => $request->photo,
                'company_id' => $companyId,
            ]);
            $supplier->save();
            $supplier->refresh();
            return Response()->json(['message' => 'updated successfully','supplier'=>$supplier],200);
        }
        return Response()->json(['message' => 'no supplier with this id'], 404);
    }
    // عرض كل الموردين
    public function getAllSuppliers(): JsonResponse
    {
        $suppliers = Supplier::all();

        if ($suppliers != null) {
            return Response()->json(['message'=>'suppliers get successfully','suppliers' => $suppliers],200);
        }
        return Response()->json(['message' => 'no suppliers'], 404);
    }
    //عرض كل الموردين التابعين لشركة ما
    public function getSuppliersByCompany($companyId): JsonResponse
    {
        $company = Company::all()->find($companyId);
        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $suppliers = DB:: table('suppliers')->where('company_id','like', $companyId)->get();
        if (count($suppliers)>0){
            return response()->json(['message'=>'suppliers for this company','suppliers' => $suppliers], 200);
        }
        else
            return response()->json(['message'=>'no suppliers for this company'], 404);
    }


    ////////////////////////////////////////////////////////////
    // اضافة صيدلية
    public function addPharmacy(Request $request): JsonResponse
    {
        $input=auth('admin-api')->user()->id;
        $request -> validate([
         // 'admin_id' => 'required',
            'name' => ['required','unique:pharmacies'],
            'address' => 'required'
        ]);

        $pharmacy = new Pharmacy([
            'admin_id' => $input,
            'name' => $request->name,
            'address' => $request->address,
        ]);

        $pharmacy->save();
        $pharmacy ->refresh();

        return Response()->json(['message' => 'pharmacy added successfully','pharmacy'=>$pharmacy],200);
    }
    // تعديل صيدلية
    public function editPharmacy(Request $request,$id): JsonResponse
    {
        $request -> validate([
            'name' => ['required',Rule::unique('pharmacies')->ignore($request['id'])],
            'address' => 'required',
        ]);
        $pharmacy = Pharmacy::all()->find($id);

        if ($pharmacy != null) {
            $pharmacy->update([
                'name' => $request->name,
                'address' => $request->address,
            ]);
            return Response()->json(['message' => 'Pharmacy updated successfully','pharmacy'=>$pharmacy],200);
        }
        return Response()->json(['message' => 'no pharmacy with this id'], 404);
    }
    //عرض كل الصيدليات
    public function getAllPharmacies(): JsonResponse
    {
        $pharmacies = Pharmacy::all();
        if ($pharmacies != null) {
            return Response()->json(['message' =>'pharmacies get successfully','pharmacies'=> $pharmacies],200);
        }
        return Response()->json(['message' => 'no pharmacies'], 404);
    }

    /////////////////////////////////////////////////////////////
    //اضافة شركة
    public function addCompany(Request $request): JsonResponse
    {
        $input=auth('admin-api')->user()->id;
        $request -> validate([
            // 'admin_id' => 'required',
            'name' => ['required','unique:companies'],
            'address' => 'required'
        ]);
        $company = new Company([
            'admin_id' => $input,
            'name' => $request['name'],
            'address' => $request['address'],
        ]);

        $company->save();
        $company ->refresh();

        return Response()->json(['message' => 'company added successfully','company'=>$company],200);
    }
    // تعديل شركة
    public function editCompany(Request $request,$id): JsonResponse
    {
        $request -> validate([
            'name' => ['required',Rule::unique('companies')->ignore($request['id'])],
            'address' => 'required',
        ]);
        $company = Company::all()->find($id);

        if ($company != null) {
            $company->update([
                'name' => $request->name,
                'address' => $request->address,
            ]);
            return Response()->json(['message' => 'company updated successfully','company'=>$company],200);
        }
        return Response()->json(['message' => 'no company with this id'], 404);
    }
    // عرض كل الشركات
    public function getAllCompanies(): JsonResponse
    {
        $companies = Company::all();
        if ($companies != null) {
            return Response()->json(['message' =>'companies get successfully','companies'=> $companies],200);
        }
        return Response()->json(['message' => 'no companies'], 404);
    }
    //عرض كل الادوية التابعة لشركة ما
    public function getDrugsByCompany($companyId): JsonResponse
    {
        $company = Company::all()->find($companyId);
        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $drugs = DB:: table('drugs')->where('company_id','like', $companyId)->get();
        if (count($drugs)>0){
            return response()->json(['message'=>'drugs for this company','drugs' => $drugs], 200);
        }
        else
            return response()->json(['message'=>'no drugs for this company'], 404);
    }

    /////////////////////////////////////////////////////////////
    //اضافة تصنيف
    public function  addDrugCategory(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|unique:drug_categories|max:255',
            'photo' => ['required','image','mimes:jpeg,png,bmp,jpg,gif,svg']
        ]);
        $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
        $request->photo->move(public_path('uploads'),$imageName);
        $path = "/uploads/$imageName";


        $category = Drug_category::query()->create([
            'name' => $request['name'],
            'photo'=>$path
        ]);
        $category->refresh();
        return response()->json([
            'message' => 'Category created successfully!',
            'category'=>$category
        ],200);
    }
    //تعديل تصنيف
    public function editDrugCategory(Request $request, $id): JsonResponse
    {
    //    return response()->json(['request' => $request->all()],200);
        $category = Drug_category::all()->find($id);
        $request->validate([
            'name' => ['required',Rule::unique('drug_categories')->ignore($id)],
            'photo' => ['required','image', 'mimes:jpeg,png,bmp,jpg,gif,svg']
        ]);
        if($category!=null){
        $category['name'] = $request->input('name');
        // تحديث الصورة إذا تم توفيرها في الطلب
        if ($request->hasFile('photo')) {
            $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
            $request->photo->move(public_path('uploads'), $imageName);
            $path = "/uploads/$imageName";
            $category['photo'] = $path;
        }

        $category->save();
        $category->refresh();
        return response()->json(['message' => 'Category updated successfully!','category'=>$category],200);
    }
        return response()->json(['message' => 'no Category with this id',],404);
    }
    // عرض كل التصنيفات
    public function getAllCategories(): JsonResponse
    {
        $categories = Drug_category::all();
        return response()->json(['message' => 'Categories get successfully!','category'=>$categories],200);
    }
    // عرض كل الأدوية التابعة لتصنيف ما
    public function getDrugsByCategory($categoryId): JsonResponse
    {
        $category = Drug_category::all()->find($categoryId);
        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        $drugs = DB:: table('drugs')->where('drug_category_id','like', $categoryId)->get();
        if (count($drugs)>0) {
            return response()->json(['message' => 'drugs for this category', 'drugs' => $drugs], 200);
        }
        else
            return response()->json(['message' => 'no drugs for this category'], 404);


    }

    //////////////////////////////////////////////////////////////////
    //اضافة دواء
    public function addDrug(Request $request, $categoryId,$companyId): JsonResponse
    {
        $category = Drug_category::all()->find($categoryId);
        $company = Company::all()->find($companyId);
        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }
        if (!$company) {
            return response()->json(['message' => 'company not found'], 404);
        }
        ////////////////
        $request->validate([
            'name' => ['required',Rule::unique('drugs')],
            'photo' => ['required','image','mimes:jpeg,png,bmp,jpg,gif,svg'],
            'price'=>'required',
            'sale_price'=>'required',
            'prescription'=>'required',
            'description'=>'required',
        ]);
        /////////////////////
        $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
        $request->photo->move(public_path('uploads'),$imageName);
        $path = "/uploads/$imageName";

        $drug = new Drug();
        $drug->name = $request->input('name');
        $drug->photo = $path;
        $drug->description = $request->input('description');
        $drug->price = $request->input('price');
        $drug->sale_price = $request->input('sale_price');
        $drug->prescription = $request->input('prescription');
        $drug->drug_category_id=$categoryId;
        $drug->company_id = $companyId;
        $drug->save();
        $drug->refresh();
        return response()->json(['message' => 'Drug added successfully','drug'=>$drug], 200);
    }
    //تعديل معلومات دواء
    public function editDrug(Request $request, $categoryId, $companyId, $drugId): JsonResponse
    {
        $category = Drug_category::all()->find($categoryId);
        $company = Company::all()->find($companyId);
        $drug = Drug::all()->find($drugId);
        if (!$category || !$company || !$drug) {
            return response()->json(['message' => 'Invalid category, company, or drug ID'], 404);
        }
        $request->validate([
            'name' => ['required',Rule::unique('drugs')->ignore($drugId)],
            'photo' => ['required','image','mimes:jpeg,png,bmp,jpg,gif,svg'],
            'price'=>'required',
            'sale_price'=>'required',
            'prescription'=>'required',
            'description'=>'required',
        ]);

        // تحديث الصورة إذا تم توفيرها في الطلب
        if ($request->hasFile('photo')) {
            $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
            $request->photo->move(public_path('uploads'), $imageName);
            $path = "/uploads/$imageName";
            $drug->photo = $path;
        }

        // تحديث باقي الحقول إذا تم توفيرها في الطلب
        $drug->name = $request->input('name', $drug->name);
        $drug->description = $request->input('description', $drug->description);
        $drug->price = $request->input('price', $drug->price);
        $drug->sale_price = $request->input('sale_price', $drug->sale_price);
        $drug->prescription = $request->input('prescription', $drug->prescription);

        $drug->save();
        $drug->refresh();
        return response()->json(['message' => 'Drug updated successfully','drug'=>$drug], 200);
    }
    //عرض كل الادوية
    public function getAllDrugs(): JsonResponse
    {
        $drugs = Drug::all();

        return response()->json(['message'=>'drugs get successfully','drugs' => $drugs], 200);
    }
    //
    public function searchForDrugDash($drugName): JsonResponse
    {
        $searched_drugs = Drug::query()
            ->where('name', 'like', '%' . $drugName . '%')
            ->get();
        if ($searched_drugs->count()>0){
            return response()->json(['message' => 'drugs search successful', 'searched_drugs' => $searched_drugs], 200);
        } else {
            return response()->json(['message' => 'no drugs found with this name'], 404);
        }
    }


}
