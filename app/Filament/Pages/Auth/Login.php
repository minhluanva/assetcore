<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Auth\Login as BaseLogin;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\UserRole;
use Carbon\Carbon;

class Login extends BaseLogin
{
    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getUsernameFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getRememberFormComponent(),
                    ])
                    ->statePath('data'),
            ),
        ];
    }

    protected function getUsernameFormComponent(): Component
    {
        return TextInput::make('username')
            ->label(__('Username'))
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();
        $username = $data['username'];
        $password = $data['password'];

        // LDAP Configuration
        $ldapHost = "ldap://192.168.100.2";
        $ldapDn = "DC=ctmatsuyard,DC=com";
        $ldapUser = $username . "@ctmatsuyard.com";

        try {
            // 1️⃣ Kết nối LDAP
            $ldapConn = ldap_connect($ldapHost);
            if (!$ldapConn) {
                throw ValidationException::withMessages([
                    'data.username' => 'Cannot connect to LDAP Server.',
                ]);
            }

            ldap_set_option($ldapConn, LDAP_OPT_PROTOCOL_VERSION, 3);
            ldap_set_option($ldapConn, LDAP_OPT_REFERRALS, 0);

            // 2️⃣ Xác thực LDAP
            if (!@ldap_bind($ldapConn, $ldapUser, $password)) {
                ldap_close($ldapConn);
                throw ValidationException::withMessages([
                    'data.username' => 'Username or password is incorrect.',
                ]);
            }

            // 3️⃣ Lấy thông tin user từ LDAP
            $filter = "(|(sAMAccountName={$username})(displayName={$username}))";
            $attributes = ["sAMAccountName", 'employeeid', "displayName", 'mail', 'department', 'description'];
            $result = ldap_search($ldapConn, $ldapDn, $filter, $attributes);

            if (!$result) {
                ldap_close($ldapConn);
                throw ValidationException::withMessages([
                    'data.username' => 'Cannot find user information in Active Directory.',
                ]);
            }

            $entries = ldap_get_entries($ldapConn, $result);
            ldap_close($ldapConn);

            if ($entries["count"] == 0) {
                throw ValidationException::withMessages([
                    'data.username' => 'Cannot find your account in Active Directory.',
                ]);
            }

            // 4️⃣ Mapping thông tin LDAP
            $manv = $entries[0]["employeeid"][0] ?? null;
            $ldapUsername = $entries[0]["samaccountname"][0] ?? $username;
            $displayName = $entries[0]["displayname"][0] ?? 'Unknown';
            $description = $entries[0]["description"][0] ?? '';
            $mail = $entries[0]["mail"][0] ?? '';

            // Department mapping
            $departmentMapping = [
                'ITS' => 'IS',
                'ABG' => 'Airbag',
                'CST' => 'Carseat',
                'BAT' => 'Armcuff',
                'MIC' => 'MIC',
                'HOF' => 'Office',
            ];
            $departmentMapped = $departmentMapping[$description] ?? $description;

            // 5️⃣ Insert/Update user trong database
// 5️⃣ Insert/Update user trong database
            DB::beginTransaction();
            try {
                $user = User::where('id_num', $manv)
                    ->orWhere('email', $mail)
                    ->first();

                if (!$user) {
                    // Tạo user mới
                    $user = User::create([
                        'name' => $displayName,        // ✅ Thêm
                        'email' => $mail ?: ($ldapUsername . '@ctmatsuyard.com'),
                        'password' => Hash::make('ldap_login'),
                        'id_num' => $manv,
                        'manv' => $manv,                      // ✅ Thêm
                        'username' => $ldapUsername,          // ✅ Thêm
                        'department' => $departmentMapped,    // ✅ Thêm
                    ]);
                    $user->assignRole(3);
                } else {
                    // Cập nhật thông tin user
                    $user->update([
                        'name' => $displayName,       // ✅ Thêm
                        'email' => $mail ?: $user->email,
                        'id_num' => $manv ?: $user->id_num,
                        'manv' => $manv ?: $user->manv,       // ✅ Thêm
                        'username' => $ldapUsername,          // ✅ Thêm
                        'department' => $departmentMapped,    // ✅ Thêm
                    ]);
                }

                DB::commit();
                // ... rest of code

                // 6️⃣ Lưu session
                session([
                    'employeeid' => $manv,
                    'display_name' => $displayName,
                    'department' => $departmentMapped,
                    'mail' => $mail,
                    'username' => $ldapUsername,
                ]);

                // 7️⃣ Đăng nhập Laravel
                Auth::guard('web')->login($user, $data['remember'] ?? false);
                session()->regenerate();
                session(['just_logged_in' => true]);

                return app(LoginResponse::class);

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('LDAP User Creation Error: ' . $e->getMessage());
                Log::error('Stack: ' . $e->getTraceAsString());
                throw ValidationException::withMessages([
                    'data.username' => 'Lỗi: ' . $e->getMessage(),  // ✅ Hiển thị lỗi chi tiết 
                ]);
            }

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('LDAP Authentication Error: ' . $e->getMessage());
            throw ValidationException::withMessages([
                'data.username' => __('Login error. Please try again.'),
            ]);
        }
    }
}