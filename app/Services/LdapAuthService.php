<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LdapAuthService
{
    protected string $ldapHost;
    protected string $ldapDn;
    protected string $ldapDomain;
    protected int $timeout;

    public function __construct(
        ?string $host = null,
        ?string $dn = null,
        ?string $domain = null,
        int $timeout = 5,
    ) {
        $this->ldapHost = $host ?: 'ldap://192.168.100.2';
        $this->ldapDn = $dn ?: 'DC=ctmatsuyard,DC=com';
        $this->ldapDomain = $domain ?: 'ctmatsuyard.com';
        $this->timeout = max(1, $timeout);
    }

    /**
     * Authenticate user via LDAP and sync with local database.
     * Throws ValidationException on failure.
     */
    public function authenticateAndSyncUser(string $username, string $password): User
    {
        $username = trim($username);
        $ldapUser = $username . '@' . $this->ldapDomain;
        $ldapConn = $this->connect();

        try {
            if (! @ldap_bind($ldapConn, $ldapUser, $password)) {
                throw ValidationException::withMessages([
                    'data.username' => __('Username or password is incorrect.'),
                ]);
            }

            $entries = $this->searchUser($ldapConn, $username);
        } finally {
            ldap_close($ldapConn);
        }

        if (($entries['count'] ?? 0) === 0) {
            throw ValidationException::withMessages([
                'data.username' => __('Cannot find your account in Active Directory.'),
            ]);
        }

        return $this->syncUserFromLdapEntry($entries[0], $username);
    }

    protected function connect()
    {
        $ldapConn = ldap_connect($this->ldapHost);

        if (! $ldapConn) {
            throw ValidationException::withMessages([
                'data.username' => __('Cannot connect to LDAP Server.'),
            ]);
        }

        ldap_set_option($ldapConn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldapConn, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldapConn, LDAP_OPT_TIMELIMIT, $this->timeout);
        ldap_set_option($ldapConn, LDAP_OPT_TIMEOUT, $this->timeout);

        if (defined('LDAP_OPT_NETWORK_TIMEOUT')) {
            ldap_set_option($ldapConn, LDAP_OPT_NETWORK_TIMEOUT, $this->timeout);
        }

        return $ldapConn;
    }

    protected function searchUser($ldapConn, string $username): array
    {
        $safeUsername = function_exists('ldap_escape')
            ? ldap_escape($username, '', LDAP_ESCAPE_FILTER)
            : str_replace(['\\', '*', '(', ')', "\0"], ['\\5c', '\\2a', '\\28', '\\29', '\\00'], $username);

        $filter = "(|(sAMAccountName={$safeUsername})(displayName={$safeUsername}))";
        $attributes = ['sAMAccountName', 'employeeid', 'displayName', 'mail', 'department', 'description'];
        $result = @ldap_search($ldapConn, $this->ldapDn, $filter, $attributes, 0, 1, $this->timeout);

        if (! $result) {
            throw ValidationException::withMessages([
                'data.username' => __('Cannot find user information in Active Directory.'),
            ]);
        }

        return ldap_get_entries($ldapConn, $result);
    }

    protected function syncUserFromLdapEntry(array $entry, string $fallbackUsername): User
    {
        $manv = $entry['employeeid'][0] ?? null;
        $ldapUsername = $entry['samaccountname'][0] ?? $fallbackUsername;
        $displayName = $entry['displayname'][0] ?? 'Unknown';
        $description = $entry['description'][0] ?? '';
        $mail = $entry['mail'][0] ?? '';

        $departmentMapping = [
            'ITS' => 'IS',
            'ABG' => 'Airbag',
            'CST' => 'Carseat',
            'BAT' => 'Armcuff',
            'MIC' => 'MIC',
            'HOF' => 'Office',
            'WHS' => 'Warehouse',
            'SAM' => 'Sale'
        ];
        $departmentMapped = $departmentMapping[$description] ?? $description;

        DB::beginTransaction();

        try {
            $user = User::query()
                ->where('id_num', $manv)
                ->orWhere('email', $mail)
                ->first();

            if (! $user) {
                $user = User::create([
                    'name' => $displayName,
                    'email' => $mail ?: ($ldapUsername . '@' . $this->ldapDomain),
                    'password' => Hash::make('ldap_login'),
                    'id_num' => $manv,
                    'manv' => $manv,
                    'username' => $ldapUsername,
                    'department' => $departmentMapped,
                ]);
                $user->assignRole(3);
            } else {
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
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('LDAP User Creation Error: ' . $e->getMessage(), ['exception' => $e]);

            throw ValidationException::withMessages([
                'data.username' => __('Error:') . ' ' . $e->getMessage(),
            ]);
        }

        session([
            'employeeid' => $manv,
            'display_name' => $displayName,
            'department' => $departmentMapped,
            'mail' => $mail,
            'username' => $ldapUsername,
        ]);

        return $user;
    }
}