# PHP_Laravel12_Login_Using_Key_Using_API

# Step 1: Install Laravel 12 Create Project 
Run command 
```php
Composer create –project laravel/laravel your folder name “^12.0”
```
# Step 2: Setup Database for .env file 
```php
 DB_CONNECTION=mysql
 DB_HOST=127.0.0.1
 DB_PORT=3306
 DB_DATABASE=your database name 
 DB_USERNAME=root
 DB_PASSWORD=
```
# Create Login Using Key Using API
# Step 3: Create Migration File For Table Create 
```php
php artisan make:model KeyAuth –m
```
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::create('fcmauths', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('login_key');      // Manual 4 digit PIN
        $table->string('fcm_token')->nullable(); // Auto Generate
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fcm_auths');
    }
};
```

# Now Run Migration
```php
php artisan migrate
```
# Step 4: Create Model
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FcmAuth extends Model
{
    protected $fillable = [
        'name',
        'email',
        'login_key',
        'fcm_token',
    ];

    protected $table = 'fcmauths';
}
```



# Step 5: Create Controller for store register and login and logout method
```php
php artisan make:controller Api/AuthController
```
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FcmAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class FcmAuthController extends Controller
{
    // REGISTER API

public function register(Request $request)
{
    $request->validate([
        'name'      => 'required',
        'email'     => 'required|email|unique:fcmauths,email',
        'login_key' => 'required|min:4|max:4'
    ]);

    // Auto-generate FCM token
    $fcmToken = Str::random(40);

    $user = FcmAuth::create([
        'name'      => $request->name,
        'email'     => $request->email,
        'login_key' => Hash::make($request->login_key),   // 👈 HASH HERE!
        'fcm_token' => $fcmToken,
    ]);

    return response()->json([
        'status' => true,
        'message' => 'User Registered Successfully',
        'data' => $user
    ]);
}

    // LOGIN API (login_key + fcm_token required)
  public function login(Request $request)
{
    $request->validate([
        'login_key' => 'required|min:4|max:4',
        'fcm_token' => 'required'
    ]);

    // Find user by FCM token
    $user = FcmAuth::where('fcm_token', $request->fcm_token)->first();

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'Invalid FCM Token'
        ], 401);
    }

    // Compare plain login key with hashed one
    if (!Hash::check($request->login_key, $user->login_key)) {
        return response()->json([
            'status' => false,
            'message' => 'Invalid Login Key'
        ], 401);
    }

    return response()->json([
        'status' => true,
        'message' => 'Login Successful',
        'user' => $user
    ]);
}

}
```

# Step 6: Create Routes for api.php file
```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\FcmAuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Yaha aap sari API based routes define karoge.
| Yeh routes automatically "api/" prefix ke sath load hote hain.
|
*/

Route::post('/register', [FcmAuthController::class, 'register']);
Route::post('/login', [FcmAuthController::class, 'login']);

```

# Now Run Project in terminal
```php
php artisan serve
```
# Create Registration Method:
# Open Postman and Select POST method 
```php
http://127.0.0.1:8000/api/register
```
 <img width="628" height="101" alt="image" src="https://github.com/user-attachments/assets/0d6487e1-d5ac-4f23-b498-89bf63e93099" />

# Select  Body-raw-json
<img width="628" height="157" alt="image" src="https://github.com/user-attachments/assets/3922899f-f590-465e-8cb3-b40ca9e70b2f" />

# Click Send Button 
 
 <img width="979" height="553" alt="image" src="https://github.com/user-attachments/assets/29739cd4-e22d-4c06-bba4-dabfee44e41d" />
 <img width="979" height="220" alt="image" src="https://github.com/user-attachments/assets/1e95b8bf-606a-4837-8557-676201f34c87" />


# After Successful Register then Now Login Method:
# Select POST method 
```php
http://127.0.0.1:8000/api/login
```
<img width="628" height="78" alt="image" src="https://github.com/user-attachments/assets/0d8f8a18-559b-46fd-9423-66b521781699" />

 
# Select  Body-raw-json and paste your login key and fcm token and click send button then success login:
 <img width="628" height="151" alt="image" src="https://github.com/user-attachments/assets/b3dc93d7-d619-4cbb-baa1-f05ce0c74d72" />

# Click Send Button 
 <img width="628" height="326" alt="image" src="https://github.com/user-attachments/assets/a29f95fd-a67f-4cd8-af2f-9e9dceb08413" />

# Above this image is successful login page 








