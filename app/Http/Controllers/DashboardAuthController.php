<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Supplier;
use App\Models\User;
use http\Env\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardAuthController extends Controller
{
    //تسجيل حساب admin
    public function adminRegister(Request $request):JsonResponse
    {
        $request->validate([
            'name'=>['required','max:55'],
            'phone'=>['required','unique:admins'],
            'email'=>['email','required',],
            'password'=>['required',],
            'address'=>['required',],
        ]);
        //here the input has it all (name , pass ,email ...)
        $input= $request->all();
        //تشفير الباسورد
        $input['password']= bcrypt($input['password']);
        $admin= Admin::query()->create($input);
        $admin->refresh();
        $accessToken =$admin->createToken('MyApp',['admin'])->accessToken;
        return response()->json([
            'message'=>'register done successfully',
            'access_Token'=>$accessToken,
            'admin'=>$admin]
        ,200);
    }
    //دخول admin
    public function adminLogin(Request $request):JsonResponse
    {
        $request->validate([
            'email'=>['required','email'],
            'password'=>'required',
        ]);

        $credentials = request(['email','password']);
        if (auth()->guard('admin')->attempt($request->only('email','password'))){
            config(['auth.guard.api.provider'=>'admin']);
            $admin = Admin::query()->select('admins.*')->find(auth()->guard('admin')->user()['id']);
            //$success=$expert;
            $accessToken =$admin->createToken('MyApp',['admin'])->accessToken;
            //$success['token']=$admin->createToken('MyApp',['admin'])->accessToken;
            return response()->json(['message'=>'login done successfully','access_Token'=>$accessToken,'admin' => $admin],200);
        }
        else{
            return response()->json(['message'=>'Unauthorized'],401);
        }
    }
    //خروج admin
    public function adminLogout(): JsonResponse
    {
        Auth::guard('admin-api')->user()->token()->revoke();
        return response()->json(['message'=>'logged out successfully'],200);
    }
    //تعديل admin
    public function adminAccountEdit(Request $request): JsonResponse
    {
        $input = $request->all();
       $id= auth('admin-api')->user()->id;
        $admin = Admin::query()->find($id);
        if($admin!=null) {
            $request->validate([
                'name' => ['required', 'max:55'],
                'phone' => ['required', Rule::unique('admins')->ignore($id)],
                'email' => ['email', 'required'],
                'password' => ['required'],
                'address' => ['required'],
            ]);
            $admin->update([
                'name' => $input['name'],
                'phone' => $input['phone'],
                'email' => $input['email'],
                'password' => bcrypt($input['password']),
                'address' => $input['address'],
            ]);

            return response()->json(['message' => 'Admin account updated successfully', 'admin' => $admin],200);
        }
        return Response()->json(['message'=>'no admin with this token'],404);

        }

//////////////////////////////////////////////////////////////////////////////////
    //تسجيل حساب owner
    public function ownerRegister(Request $request,$pharmacy_id): \Illuminate\Http\JsonResponse
    {
        $pharmacyId=intval(request('pharmacy_id'));
        $owner=DB::table('users')->where('pharmacy_id','like', $pharmacyId)
            ->where('is_admin','like',true)->get();
        if (count($owner)<1) {
            $request->validate([
                'name' => ['required', 'max:55'],
                'email' => ['email', 'required', 'unique:users'],
                'password' => ['required',],
                'address' => ['required',],
                'phone' => ['required', 'unique:users'],
                'photo' => ['required', 'image', 'mimes:jpeg,png,bmp,jpg,gif,svg'],
                //'is_admin'=>['required','integer'],
               // 'pharmacy_id' => ['required', 'integer'],
            ]);
            $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
            $request->photo->move(public_path('uploads'), $imageName);
            $path = "/uploads/$imageName";
            $input = $request->all();
            $input['is_admin'] = true;
            $input['photo'] = $path;
            $input['pharmacy_id'] =$pharmacy_id;
            //تشفير الباسورد
            $input['password'] = bcrypt($input['password']);
            $user = User::query()->create($input);
            $user->refresh();
            $accessToken = $user->createToken('MyApp', ['user'])->accessToken;
            return response()->json(['message' => 'register done successfully',
                'access_Token' => $accessToken,
                'owner' => $user,
            ], 200);
        }
        else
            return response()->json(['message' => 'you already have owner for this pharmacy'], 403);
    }
    //دخول user
    public function userLogin(Request $request):JsonResponse
    {
        $request->validate([
            'email'=>['required','email'],
            'password'=>'required',
        ]);
        $credentials = request(['email','password']);
        // $credentials['active']=1;
        // $credentials['deleted_at']=null;


        if (auth()->guard('user')->attempt($request->only('email','password'))){
            config(['auth.guard.api.provider'=>'user']);
            $user = User::query()->select('users.*')->find(auth()->guard('user')->user()['id']);
            //$success=$user;
            $accessToken =$user->createToken('MyApp',['user'])->accessToken;
            return response()->json(['message'=>'login done successfully','access_Token'=>$accessToken,'owner' => $user],200);
        }
        else{
            return response()->json(['message'=>'Unauthorized'],401);
        }
    }
    //خروج user
    public function userLogout(): JsonResponse
    {
        Auth::guard('user-api')->user()->token()->revoke();
        return response()->json(['message'=>'logged out successfully'],200);
    }
    //تعديل owner
    public function ownerAccountEdit(Request $request,$id,$pharmacy_id): JsonResponse
    {
        $input = $request->all();
        $owner = User::query()->find($id);
        if ($owner != null) {
            $request->validate([
                'name' => ['required', 'max:55'],
                'email' => ['email', 'required',Rule::unique('users')->ignore($id)],
                'password' => ['required'],
                'address' => ['required'],
                'phone' => ['required', Rule::unique('users')->ignore($id)],
                'photo'=>['required','image','mimes:jpeg,png,bmp,jpg,gif,svg'],
            ]);
            if ($request->hasFile('photo')) {
                $imageName = rand() . '.' . $request->photo->getClientOriginalExtension();
                $request->photo->move(public_path('uploads'), $imageName);
                $path = "/uploads/$imageName";
                $owner['photo'] = $path;
            }
            $owner->update([
                'name' =>$input ['name'],
                'email' => $input['email'],
                'password' => bcrypt($input['password']),
                'address' => $input['address'],
                'phone' => $input['phone'],
            ]);

            $owner->save();
            $owner->refresh();
            return response()->json(['message'=>'updated successfully',
                'owner'=>$owner],200);
        }
        return response()->json(['message'=>'no owner with this id'],404);
    }

}
