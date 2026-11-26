<?php

namespace App\Http\Controllers;

use App\Models\Back_bill;
use App\Models\Back_drug;
use Carbon\Carbon;
use App\Models\Customer_bill;
use App\Models\Customer_drug;
use App\Models\Drug;
use App\Models\Pharmacy_drug;
use App\Models\Supplier;
use App\Models\Supplier_bill;
use App\Models\Supplier_drug;
use App\Models\User;
use http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;


class PharmaAssistController extends Controller
{
    //اضافة حساب trainee
    public function  addTrainee(Request $request): \Illuminate\Http\JsonResponse
    {
        if (auth('user-api')->user()->is_admin ==true) {
            $request->validate([
            'name'=>['required','max:55'],
            'email'=>['email','required','unique:users'],
            'password'=>['required',],
            'address'=>['required',],
            'phone'=>['required','unique:users'],
            'photo'=>['required','image','mimes:jpeg,png,bmp,jpg,gif,svg'],
            //'is_admin'=>['required',],
           // 'pharmacy_id'=>['required',],
        ]);
        $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
        $request->photo->move(public_path('uploads'),$imageName);
        $path = "/uploads/$imageName";
        $input= $request->all();
        //تشفير الباسورد
        $input['password']= bcrypt($input['password']);
        //تثبيت القيمة البوليانية
        $input['is_admin']=false;
        $input['photo']=$path;
        //اخذ ايدي الصيلية الخاص بالمتدرب من توكن المالك
        $input['pharmacy_id']=auth('user-api')->user()->pharmacy_id;
        $user= User::query()->create($input);
        $user->refresh();
        $accessToken =$user->createToken('MyApp',['user'])->accessToken;
        return response()->json(['message'=>'trainee added successfully',
            'access_Token'=>$accessToken,
            'trainee'=>$user ,
        ],200);
    }
        else
            return response()->json(['message' => 'This action is not available for trainee'], 403);
    }
    //تعديل trainee
    public function traineeAccountEdit(Request $request): JsonResponse
    {
        if (auth('user-api')->user()->is_admin ==true) {
            $input = $request->all();
        $trainee = User::query()->find($input['id']);
        if($trainee!=null) {
            $request->validate([
                'name' => ['required', 'max:55'],
                'email' => ['email','required',Rule::unique('users')->ignore($input['id'])],
                'password' => ['required'],
                'address' => ['required'],
                'phone' => ['required', Rule::unique('users')->ignore($input['id'])],
                'photo'=>['required','image','mimes:jpeg,png,bmp,jpg,gif,svg'],
            ]);
            if ($request->hasFile('photo')) {
                $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
                $request->photo->move(public_path('uploads'), $imageName);
                $path = "/uploads/$imageName";
                $trainee['photo'] = $path;
            }
            $trainee->update([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => bcrypt($input['password']),
                'address' => $input['address'],
                'phone' => $input['phone'],
            ]);
            $trainee->save();
            $trainee->refresh();
            return response()->json(['message' => 'updated successfully',
                'trainee' => $trainee], 200);
        }
        return Response()->json(['message'=>'no trainee with this id'],404);
    }
        else
            return response()->json(['message' => 'This action is not available for trainee'], 403);
    }
    // عرض كل المتدربين لدى صيدلية
    public function getAllTrainees (): JsonResponse
    {
        if (auth('user-api')->user()->is_admin ==true) {
            $pharmacy_id = auth('user-api')->user()->pharmacy_id;
        $trainee=DB::table('users')->where('pharmacy_id','like',$pharmacy_id)
            ->where('is_admin','like',false)
            ->get();

        if (count($trainee)>0) {
            return Response()->json(['message'=>'All trainees get successfully','trainees' => $trainee],200);
        }
        return Response()->json(['message' => 'no trainees for this pharmacy'], 404);
    }
else
return response()->json(['message' => 'This action is not available for trainee'], 403);
}

///////////////////////////////////////////////////////////
//اضافة فاتورة زبون
    public function addCustomerBill(Request $request): JsonResponse
{
        $request->validate([
            'drug_id' => 'required|array',
            'drug_id.*' => 'required|exists:drugs,id', // تحقق من وجود الدواء
            'amount' => 'required|array',
            'amount.*' => 'required_with:drug_id.*|integer|min:1', // يجب أن تكون موجودة إذا تم إدخال رقم الدواء
        ],[
            'amount.*.required_with' => 'كمية الدواء مطلوبة إذا تم إدخال رقم الدواء'
        ]);

    $user_id = auth('user-api')->user()->id;
    $total_price=0;
    //creating bill
    $customer_bill = new Customer_bill([
        'user_id' => $user_id,
        'total_price'=>$total_price,
    ]);
    $customer_bill->save();
    $customer_bill->refresh();
    $latestCustomerBill = Customer_bill::latest()->first();
    $customer_bill_id = $latestCustomerBill->id;

    $pharmacy_id=auth('user-api')->user()->pharmacy_id;
    foreach ($request->drug_id as $key => $value){
          $existingPharmacyDrug = Pharmacy_drug::where('pharmacy_id', $pharmacy_id)
              ->where('drug_id', $value)
              ->where('amount','>', 0)
              ->first();

          $amountToSub = intval($request->amount[$key]);
          if (!$existingPharmacyDrug) {
              $customer_bill->delete();
              return response()->json(['message' =>'you do not have drug with this id','drug_id'=>$value], 404);
          }
          else {
              if($amountToSub>$existingPharmacyDrug->amount){
                  $customer_bill->delete();
                  return response()->json(['message' => 'sorry! the amount you want to sell is more than you have!!','drug_amount'=>$existingPharmacyDrug->amount], 422);
              }
              else
              {   //
                  $row = [
                      'customer_bill_id' => $customer_bill_id,
                      'drug_id' => $value,
                      'amount' => $request->amount[$key],
                  ];
                  $customer_drug = new Customer_drug($row);
                  $customer_drug->save();
                  $customer_drug->refresh();
                  //editing amount
                  $old_amount=$existingPharmacyDrug->amount;
                  $total_amount= $old_amount-$amountToSub;
                  $existingPharmacyDrug['amount']=$total_amount;
                  $existingPharmacyDrug->save();
                  $existingPharmacyDrug->refresh();
              }

          }
       }///////////////////////////////////
    $customer_drugs_for_this_bill = DB::table('customer_drugs')
        ->join('drugs', 'customer_drugs.drug_id', '=', 'drugs.id')
        ->where('customer_drugs.customer_bill_id', $customer_bill_id)
        ->select(
            'customer_drugs.*',
            'drugs.name',
            'drugs.sale_price as unit_price',
            DB::raw('drugs.sale_price * customer_drugs.amount as total_price')
        )
        ->get();
    $total_cost = $customer_drugs_for_this_bill->sum('total_price');
    $customer_bill['total_price']=$total_cost;
    $customer_bill->save();
    $customer_bill->refresh();

    if (count($customer_drugs_for_this_bill)>0) {
        return response()->json(['message' => 'customer bill added successfully','customer_bill' => $customer_bill
            ,'drugs for this bill' => $customer_drugs_for_this_bill], 200);
    }
    else
        return response()->json(['message' => 'no drugs for this bill'], 404);

}
// عرض فاتورة زبون
    public function showCustomerBill($bill_id): JsonResponse
    {
        $customer_bill = DB:: table('customer_bills')->where('id','like', $bill_id)->get();
        if (count($customer_bill)>0) {
            $customer_drugs_for_this_bill = DB::table('customer_drugs')
                ->join('drugs', 'customer_drugs.drug_id', '=', 'drugs.id')
                ->where('customer_drugs.customer_bill_id', $bill_id)
                ->select(
                    'customer_drugs.*',
                    'drugs.name',
                    'drugs.sale_price as unit_price',
                    DB::raw('drugs.sale_price * customer_drugs.amount as total_price')
                )
                ->get();

            if (count($customer_drugs_for_this_bill) > 0) {
                return response()->json(['message' => 'customer bill info', 'customer_bill' => $customer_bill
                    , 'drugs for this bill' => $customer_drugs_for_this_bill], 200);
            } else
                return response()->json(['message' => 'no drugs for this bill','customer_bill' => $customer_bill], 404);

        } else
            return response()->json(['message' => 'no customer bill for this id'], 404);
    }
// عرض كل فواتير بيع الصيدلية
    public function getAllCustomerBills(): JsonResponse
    {
        $pharmacy_id=auth('user-api')->user()->pharmacy_id;
        $customer_bills =Customer_bill::join('users', 'customer_bills.user_id', '=', 'users.id')
            ->where('users.pharmacy_id', $pharmacy_id)
            ->select('customer_bills.*')
            ->get();
                return response()->json(['message' => 'All customer bills get successfully', 'customer_bills' => $customer_bills], 200);


    }
    /////////////////////////////////////////////////////////////////
//اضافة فاتورة شراء من المرود
    public function addSupplierBill(Request $request): JsonResponse
    {
        $request->validate([
            'company_id'=>'required|integer|exists:companies,id',
            'supplier_id'=>'required|integer|exists:suppliers,id',
            'drug_id' => 'required|array',
            'drug_id.*' => 'required|exists:drugs,id', // تحقق من وجود الدواء
            'amount' => 'required|array',
            'amount.*' => 'required_with:drug_id.*|integer|min:1', // يجب أن تكون موجودة إذا تم إدخال رقم الدواء
        ],[
            'amount.*.required_with' => 'كمية الدواء مطلوبة إذا تم إدخال رقم الدواء'
        ]);
        $supplier_id = intval(request('supplier_id'));
        $company_id = intval(request('company_id'));
        $pharmacy_id=auth('user-api')->user()->pharmacy_id;


        $supplier_company = DB::table('suppliers')->where('id', $supplier_id)->value('company_id');
        if ($supplier_company==$company_id) {
            $user_id = auth('user-api')->user()->id;
            $total_price = 0;
            $supplier_bill = new supplier_bill([
                'company_id'=>$company_id,
                'supplier_id'=>$supplier_id,
                'user_id' => $user_id,
                'total_price' => $total_price,
            ]);
            $supplier_bill->save();
            $supplier_bill->refresh();
            $latestSupplierBill = Supplier_bill::latest()->first();
            $Supplier_bill_id = $latestSupplierBill->id;


            foreach ($request->drug_id as $key => $value) {
                $row = [
                    'supplier_bill_id' => $Supplier_bill_id,
                    'drug_id' => $value,
                    'amount' => $request->amount[$key],
                ];
                $Supplier_drug = new Supplier_drug($row);
                $Supplier_drug->save();
                $Supplier_drug->refresh();

            }///////////////////////////////////
            $expDate = Carbon::now()->addDays(10); // تاريخ الانتهاء بعد 10 أيام من اليوم الحالي

            foreach ($request-> drug_id as $key => $value) {
//                $existingPharmacyDrug = Pharmacy_drug::where('pharmacy_id', $pharmacy_id)
//                    ->where('drug_id', $value)
//                    ->first();
                $amountToAdd = intval($request->amount[$key]);
//                if (!$existingPharmacyDrug) {
                    $row2 = [
                        'pharmacy_id' => $pharmacy_id,
                        'drug_id' => $value,
                        'amount' => $amountToAdd,
                        'exp_date' => $expDate,
                    ];

                    $pharmacy_drug = new Pharmacy_drug($row2);
                    $pharmacy_drug->save();
                    $pharmacy_drug->refresh();
//                }
//                else {
//                    $total_amount= $amountToAdd+$existingPharmacyDrug->amount;
//                    $existingPharmacyDrug['amount']=$total_amount;
//                    $existingPharmacyDrug->save();
//                    $existingPharmacyDrug->refresh();
//
//                }
            }

///////////////////////////////////
            $supplier_drugs_for_this_bill = DB::table('supplier_drugs')
                ->join('drugs', 'supplier_drugs.drug_id', '=', 'drugs.id')
                ->where('supplier_drugs.supplier_bill_id', $Supplier_bill_id)
                ->select(
                    'supplier_drugs.*',
                    'drugs.name',
                    'drugs.price as unit_price',
                    DB::raw('drugs.price * supplier_drugs.amount as total_price')
                )
                ->get();
            $total_cost = $supplier_drugs_for_this_bill->sum('total_price');
            $supplier_bill['total_price'] = $total_cost;
            $supplier_bill->save();
            $supplier_bill->refresh();

            if (count($supplier_drugs_for_this_bill) > 0) {
                return response()->json(['message' => 'supplier bill added successfully', 'supplier_bill' => $supplier_bill
                    , 'drugs for this bill' => $supplier_drugs_for_this_bill], 200);
            } else
                return response()->json(['message' => 'no drugs for this bill'], 404);
        }
        else
            return response()->json(['message' => 'the supplier belong to another company'], 404);

    }
// عرض فاتورة شراء من المورد
    public function showSupplierBill($bill_id): JsonResponse
    {
        $supplier_bill = DB:: table('supplier_bills')->where('id','like', $bill_id)->get();
        if (count($supplier_bill)>0) {
            $supplier_drugs_for_this_bill = DB::table('supplier_drugs')
                ->join('drugs', 'supplier_drugs.drug_id', '=', 'drugs.id')
                ->where('supplier_drugs.supplier_bill_id', $bill_id)
                ->select(
                    'supplier_drugs.*',
                    'drugs.name',
                    'drugs.price as unit_price',
                    DB::raw('drugs.price * supplier_drugs.amount as total_price')
                )
                ->get();

            if (count($supplier_drugs_for_this_bill) > 0) {
                return response()->json(['message' => 'supplier bill info', 'supplier_bill' => $supplier_bill
                    , 'drugs for this bill' => $supplier_drugs_for_this_bill], 200);
            } else
                return response()->json(['message' => 'no drugs for this bill','supplier_bill' => $supplier_bill], 404);

        } else
            return response()->json(['message' => 'no supplier bill for this id'], 404);
    }
// عرض كل فواتير شراء (تزويد) الصيدلية
    public function getAllSupplierBills(): JsonResponse
    {
        $pharmacy_id=auth('user-api')->user()->pharmacy_id;
        $supplier_bills =Supplier_bill::join('users', 'supplier_bills.user_id', '=', 'users.id')
            ->where('users.pharmacy_id', $pharmacy_id)
            ->select('supplier_bills.*')
            ->get();
        return response()->json(['message' => 'All supplier bills get successfully', 'supplier_bills' => $supplier_bills], 200);

    }
    /////////////////////////////////////////////////////////////////////
//اضافة فاتورة ارجاع من المرود
    public function addBackBill(Request $request): JsonResponse
    {
        $request->validate([
            'company_id'=>'required|integer|exists:companies,id',
            'supplier_id'=>'required|integer|exists:suppliers,id',
            'drug_id' => 'required|array',
            'drug_id.*' => 'required|exists:drugs,id', // تحقق من وجود الدواء
            'amount' => 'required|array',
            'amount.*' => 'required_with:drug_id.*|integer|min:1', // يجب أن تكون موجودة إذا تم إدخال رقم الدواء
        ],[
            'amount.*.required_with' => 'كمية الدواء مطلوبة إذا تم إدخال رقم الدواء'
        ]);
        $supplier_id = intval(request('supplier_id'));
        $company_id = intval(request('company_id'));
        $pharmacy_id=auth('user-api')->user()->pharmacy_id;

        //للتأكد من ان المورد تابع للشركة المدخلة
        $supplier_company = DB::table('suppliers')->where('id', $supplier_id)->value('company_id');
        if ($supplier_company==$company_id) {
            $user_id = auth('user-api')->user()->id;
            $total_price = 0;
            //creating bill
            $back_bill = new back_bill([
                'company_id'=>$company_id,
                'supplier_id'=>$supplier_id,
                'user_id' => $user_id,
                'total_price' => $total_price,
            ]);
            $back_bill->save();
            $back_bill->refresh();
            $latestBackBill = Back_bill::latest()->first();
            $back_bill_id = $latestBackBill->id;

            ///////////////////////////////////
            $expDate = Carbon::now()->addDays(10); // تاريخ الانتهاء بعد 10 أيام من اليوم الحالي

            foreach ($request-> drug_id as $key => $value) {
                $existingPharmacyDrug = Pharmacy_drug::where('pharmacy_id', $pharmacy_id)
                    ->where('drug_id', $value)
                    ->where('amount','>', 0)
                    ->first();
                $amountToSub = intval($request->amount[$key]);
                if (!$existingPharmacyDrug) {
                    $back_bill->delete();
                    return response()->json(['message' =>'you do not have drug with this id','drug_id'=>$value], 404);
                }
                else
                {
                    if($amountToSub>$existingPharmacyDrug->amount){
                        $back_bill->delete();
                        return response()->json(['message' => 'sorry! the amount you want to back is more than you have!!','drug_amount'=>$existingPharmacyDrug->amount], 422);
                    }
                    else
                    {   //
                        $row = [
                            'back_bill_id' => $back_bill_id,
                            'drug_id' => $value,
                            'amount' => $request->amount[$key],
                        ];
                        $back_drug = new Back_drug($row);
                        $back_drug->save();
                        $back_drug->refresh();
                        //editing amount
                        $old_amount=$existingPharmacyDrug->amount;
                        $total_amount= $old_amount-$amountToSub;
                        $existingPharmacyDrug['amount']=$total_amount;
                        $existingPharmacyDrug->save();
                        $existingPharmacyDrug->refresh();
                    }

                }

            }
///////////////////////////////////
            $back_drugs_for_this_bill = DB::table('back_drugs')
                ->join('drugs', 'back_drugs.drug_id', '=', 'drugs.id')
                ->where('back_drugs.back_bill_id', $back_bill_id)
                ->select(
                    'back_drugs.*',
                    'drugs.name',
                    'drugs.price as unit_price',
                    DB::raw('drugs.price * back_drugs.amount as total_price')
                )
                ->get();
            $total_cost = $back_drugs_for_this_bill->sum('total_price');
            $back_bill['total_price'] = $total_cost;
            $back_bill->save();
            $back_bill->refresh();

            if (count($back_drugs_for_this_bill) > 0) {
                return response()->json(['message' => 'back bill added successfully', 'back_bill' => $back_bill
                    , 'drugs for this bill' => $back_drugs_for_this_bill], 200);
            } else
                return response()->json(['message' => 'no drugs for this bill'], 404);
        }
        else
            return response()->json(['message' => 'the supplier belong to another company'], 404);

    }
// عرض فاتورة ارجاع من المورد
    public function showBackBill($bill_id): JsonResponse
    {
        $back_bill = DB:: table('back_bills')->where('id','like', $bill_id)->get();
        if (count($back_bill)>0) {
            $back_drugs_for_this_bill = DB::table('back_drugs')
                ->join('drugs', 'back_drugs.drug_id', '=', 'drugs.id')
                ->where('back_drugs.back_bill_id', $bill_id)
                ->select(
                    'back_drugs.*',
                    'drugs.name',
                    'drugs.price as unit_price',
                    DB::raw('drugs.price * back_drugs.amount as total_price')
                )
                ->get();

            if (count($back_drugs_for_this_bill) > 0) {
                return response()->json(['message' => 'back bill info', 'back_bill' => $back_bill
                    , 'drugs for this bill' => $back_drugs_for_this_bill], 200);
            } else
                return response()->json(['message' => 'no drugs for this bill','back_bill' => $back_bill], 404);

        } else
            return response()->json(['message' => 'no back bill for this id'], 404);
    }
// عرض كل فواتير ارجاع (منتهي الصلاحية ) الصيدلية
    public function getAllBackBills(): JsonResponse
    {
        $pharmacy_id=auth('user-api')->user()->pharmacy_id;
        $back_bills =Back_bill::join('users', 'back_bills.user_id', '=', 'users.id')
            ->where('users.pharmacy_id', $pharmacy_id)
            ->select('back_bills.*')
            ->get();
        return response()->json(['message' => 'All back bills get successfully', 'back_bills' => $back_bills], 200);


    }
    /////////////////////////////////////////////////////////////////////
// عرض الادوية الموجودة في الصيدلية
    public function getMyDrugs(): JsonResponse{
        $pharmacy_id=auth('user-api')->user()->pharmacy_id;
        $pharmacy_drugs = Pharmacy_drug::join('drugs', 'pharmacy_drugs.drug_id', '=', 'drugs.id')
            ->where('pharmacy_drugs.pharmacy_id', $pharmacy_id)
            ->where('pharmacy_drugs.amount','>', 0)
            ->select('drugs.id', 'drugs.name', 'drugs.photo')
            ->distinct()
            ->get();
        if (count($pharmacy_drugs)>0){
            return response()->json(['message' => 'your drugs get successfully', 'pharmacy_drugs' => $pharmacy_drugs], 200);
        }
        else
            return response()->json(['message' => 'you do not have any drug!!'], 404);
    }
// عرض الادوية الموجودة في الصيدلية حسب الشركة
    public function getMyDrugsByCompany($companyId): JsonResponse
    {
        $pharmacy_id=auth('user-api')->user()->pharmacy_id;
        $pharmacy_drugs = Pharmacy_drug::join('drugs', 'pharmacy_drugs.drug_id', '=', 'drugs.id')
            ->where('pharmacy_drugs.pharmacy_id', $pharmacy_id)
            ->where('pharmacy_drugs.amount','>', 0)
            ->where('drugs.company_id', $companyId)
            ->select('drugs.id', 'drugs.name', 'drugs.photo')
            ->distinct()
            ->get();
        if (count($pharmacy_drugs)>0){
            return response()->json(['message' => 'your drugs get successfully', 'pharmacy_drugs' => $pharmacy_drugs], 200);
        }
        else
            return response()->json(['message' => 'you do not have any drug from this company'], 404);
    }
// عرض الادوية الموجودة في الصيدلية حسب التصنيف
    public function getMyDrugsByCategory($categoryId): JsonResponse
    {
        $pharmacy_id=auth('user-api')->user()->pharmacy_id;
        $pharmacy_drugs = Pharmacy_drug::join('drugs', 'pharmacy_drugs.drug_id', '=', 'drugs.id')
            ->where('pharmacy_drugs.pharmacy_id', $pharmacy_id)
            ->where('pharmacy_drugs.amount','>', 0)
            ->where('drugs.drug_category_id', $categoryId)
            ->select('drugs.id', 'drugs.name', 'drugs.photo')
            ->distinct()
            ->get();
        if (count($pharmacy_drugs)>0){
            return response()->json(['message' => 'your drugs get successfully', 'pharmacy_drugs' => $pharmacy_drugs], 200);
        }
        else
            return response()->json(['message' => 'you do not have any drug from this category'], 404);
    }
// عرض الادوية غير الموجودة بالصيدلية
    public function showWantingDrugs(): JsonResponse
    {
        $pharmacy_id = auth('user-api')->user()->pharmacy_id;

        // الأدوية التي لديها كمية صفر في جدول pharmacy_drugs
        $pharmacy_drugs1 = Pharmacy_drug::join('drugs', 'pharmacy_drugs.drug_id', '=', 'drugs.id')
            ->where('pharmacy_drugs.pharmacy_id', $pharmacy_id)
            ->select('drugs.id', 'drugs.name', 'drugs.photo')
            ->groupBy('drugs.id', 'drugs.name', 'drugs.photo')
            ->havingRaw('SUM(pharmacy_drugs.amount) = 0')
            ->distinct()
            ->get();

        // الأدوية التي لم تتم شراؤها من قبل (غير موجودة في جدول pharmacy_drugs)
        $pharmacy_drugs2 = Drug::whereNotIn('id', function ($query) use ($pharmacy_id) {
            $query->select('drug_id')->from('pharmacy_drugs')->where('pharmacy_id', $pharmacy_id);
        })->select('id', 'name', 'photo')
            ->get();

        $combined_drugs = $pharmacy_drugs1->concat($pharmacy_drugs2);

        if ($combined_drugs->count() > 0) {
            return response()->json(['message' => 'drugs not available in your pharmacy get successfully', 'wanting_drugs' => $combined_drugs], 200);
        } else {
            return response()->json(['message' => 'you do not have drugs to buy'], 404);
        }
    }
// عرض دواء بالفارما
    public function showDrug($drugId): JsonResponse
    {
        $drug = Drug::find($drugId);

        if ($drug) {
            $pharmacy_id = auth('user-api')->user()->pharmacy_id;

            $pharmacy_drugs = Pharmacy_drug::where('pharmacy_id', $pharmacy_id)
                ->where('drug_id', $drugId)
                ->where('exp_date', '>', Carbon::now())
                ->get();

            $drug_info = $drug;

            if (count($pharmacy_drugs) > 0) {
                $totalAmount = $pharmacy_drugs->sum('amount');
                $drug_info->amount = $totalAmount;
            } else {
                $drug_info->amount = 0;
            }
            return response()->json(['message' => 'your drug info get successfully', 'drug_info' => $drug_info], 200);
        } else {
            return response()->json(['message' => 'no drug with this id'], 404);
        }
    }
//////////////////////////////////////////////////////////////
//تابع البحث عن دواء في الصيدلية
    public function searchForDrug($drugName): JsonResponse
    {
        $drugs = Drug::query()
            ->where('name', 'like', '%' . $drugName . '%')
            ->get();

        if ($drugs->count() > 0) {
            $pharmacy_id = auth('user-api')->user()->pharmacy_id;

            $searched_drugs = [];

            foreach ($drugs as $drug) {
                $pharmacy_drugs = Pharmacy_drug::where('pharmacy_id', $pharmacy_id)
                    ->where('drug_id', $drug->id)
                    ->where('exp_date', '>', Carbon::now())
                    ->get();

                $drug_info = $drug;

                if (count($pharmacy_drugs) > 0) {
                    $totalAmount = $pharmacy_drugs->sum('amount');
                    $drug_info->amount = $totalAmount;
                } else {
                    $drug_info->amount = 0;
                }

                $searched_drugs[] = $drug_info;
            }

            return response()->json(['message' => 'drugs search successful', 'searched_drugs' => $searched_drugs], 200);
        } else {
            return response()->json(['message' => 'no drugs found with this name'], 404);
        }
    }
///////////////////////////////////////////////////////////
// عرض الفواتير عند تاريخ معين
    public function getCustomerBillsByDate(Request $request): JsonResponse
    {
        $pharmacy_id = auth('user-api')->user()->pharmacy_id;
        $date = $request->input('date'); // التاريخ الذي نريد عرض الفواتير عنده

        // الفواتير عند شهر معين
        if ($request->has('month')&& $request->has('year')) {
            $month = $request->input('month');
            $year = $request->input('year');
            $customer_bills = Customer_bill::join('users', 'customer_bills.user_id', '=', 'users.id')
                ->where('users.pharmacy_id', $pharmacy_id)
                ->whereMonth('customer_bills.created_at', $month)
                ->whereYear('customer_bills.created_at', $year)
                ->select('customer_bills.*')
                ->get();
        }
        // الفواتير عند يوم معين
        else {
            $customer_bills = Customer_bill::join('users', 'customer_bills.user_id', '=', 'users.id')
                ->where('users.pharmacy_id', $pharmacy_id)
                ->whereDate('customer_bills.created_at', $date)
                ->select('customer_bills.*')
                ->get();
        }

        if (count($customer_bills)>0)
            return response()->json(['message' => 'Customer bills retrieved successfully', 'customer_bills' => $customer_bills], 200);
        else
            return response()->json(['message' => 'no Customer bills in this date'], 404);

    }

//////////////////////////////////////////////////////////////////
//عرض الربح عند تاريخ معين
    public function calculateTotalMonthlyProfit(Request $request): JsonResponse
    {
        $pharmacy_id = auth('user-api')->user()->pharmacy_id;
        $month = $request->input('month'); // افترض أن الركوست يحتوي على متغير "month"
        //total_profit
        $year = $request->input('year');
        $totalProfit = DB::table('customer_drugs')
            ->join('drugs', 'customer_drugs.drug_id', '=', 'drugs.id')
            ->join('customer_bills', 'customer_drugs.customer_bill_id', '=', 'customer_bills.id')
            ->join('users', 'customer_bills.user_id', '=', 'users.id')
            ->where('users.pharmacy_id', $pharmacy_id)
            ->whereMonth('customer_drugs.created_at', $month)
            ->whereYear('customer_bills.created_at', $year)
            ->select(DB::raw('SUM((drugs.sale_price - drugs.price) * customer_drugs.amount) as total_profit'))
            ->first();
        //////////////////////////////////////////
        // most sale
        $bestSellingDrug = DB::table('customer_drugs')
            ->join('drugs', 'customer_drugs.drug_id', '=', 'drugs.id')
            ->join('customer_bills', 'customer_drugs.customer_bill_id', '=', 'customer_bills.id')
            ->join('users', 'customer_bills.user_id', '=', 'users.id')
            ->where('users.pharmacy_id', $pharmacy_id)
            ->where('customer_drugs.created_at', '>=', now()->startOfMonth())
            ->where('customer_drugs.created_at', '<=', now()->endOfMonth())
            ->select(
                'drugs.id',
                'drugs.name',
                'drugs.photo',
                'drugs.price',
                'drugs.sale_price',
                'drugs.description',
                DB::raw('SUM(customer_drugs.amount) as total_sold')
            )
            ->groupBy('drugs.id', 'drugs.name', 'drugs.photo','drugs.price',
                'drugs.sale_price',
                'drugs.description',)
            ->orderByDesc('total_sold')
            ->first();

//        if ($totalProfit->) {
//            return response()->json(['message' => 'Best selling drug information retrieved successfully', 'best_selling_drug' => $bestSellingDrug], 200);
//        } else {
//            return response()->json(['message' => 'No data available for best selling drug'], 404);
//        }
        return response()->json(['message' => 'Total monthly profit calculated successfully', 'total_profit' => $totalProfit,'bestSellingDrug'=>$bestSellingDrug], 200);
    }

}
