<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LdapAuthService
{
    protected string $ldapHost = "ldap://192.168.100.2";
    protected string $ldapDn = "DC=ctmatsuyard,DC=com";

    /**
     * Authenticate user via LDAP and sync with local database.
     * Throws ValidationException on failure.
     */
    public function authenticateAndSyncUser(string $username, string $password): User
    {
        $ldapUser = $username . "@ctmatsuyard.com";

        // 1️⃣ Kết nối LDAP
        $ldapConn = ldap_connect($this->ldapHost);
        if (!$ldapConn) {
            throw ValidationException::withMessages([
                'data.username' => __('Cannot connect to LDAP Server.'),
            ]);
        }

        ldap_set_option($ldapConn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldapConn, LDAP_OPT_REFERRALS, 0);

        // 2️⃣ Xác thực LDAP
        if (!@ldap_bind($ldapConn, $ldapUser, $password)) {
            ldap_close($ldapConn);
            throw ValidationException::withMessages([
                'data.username' => __('Username or password is incorrect.'),
            ]);
        }

        // 3️⃣ Lấy thông tin user từ LDAP
        $filter = "(|(sAMAccountName={$username})(displayName={$username}))";
        $attributes = ["sAMAccountName", 'employeeid', "displayName", 'mail', 'department', 'description']; 
        $result = ldap_search($ldapConn, $this->ldapDn, $filter, $attributes);

        if (!$result) {
            ldap_close($ldapConn);
            throw ValidationException::withMessages([
                'data.username' => __('Cannot find user information in Active Directory.'),
            ]);
        }

        $entries = ldap_get_entries($ldapConn, $result);
        ldap_close($ldapConn);

        if ($entries["count"] == 0) {
            throw ValidationException::withMessages([
                'data.username' => __('Cannot find your account in Active Directory.'),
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

        DB::beginTransaction();
        try {
            $user = User::where('id_num', $manv)
                ->orWhere('email', $mail)
                ->first();

            if (!$user) {
                // Tạo user mới
                $user = User::create([
                    'name' => $displayName,
                    'email' => $mail ?: ($ldapUsername . '@ctmatsuyard.com'),
                    'password' => Hash::make('ldap_login'),
                    'id_num' => $manv,
                    'manv' => $manv,
                    'username' => $ldapUsername,
                    'department' => $departmentMapped,
                ]);
                $user->assignRole(3);
            } else {
                // Cập nhật thông tin user
                $user->update([
                    'name' => $displayName,
                    'email' => $mail ?: $user->email,
                    'id_num' => $manv ?: $user->id_num,
                    'manv' => $manv ?: $user->manv,
                    'username' => $ldapUsername,
                    'department' => $departmentMapped,
                ]);
            }

            DB::commit();

            // Lưu session
            session([
                'employeeid' => $manv,
                'display_name' => $displayName,
                'department' => $departmentMapped,
                'mail' => $mail,
                'username' => $ldapUsername,
            ]);

            return $user;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('LDAP User Creation Error: ' . $e->getMessage());
            Log::error('Stack: ' . $e->getTraceAsString());
            throw ValidationException::withMessages([
                'data.username' => __('Error:') . ' ' . $e->getMessage(),
            ]);
        }
    }
}
