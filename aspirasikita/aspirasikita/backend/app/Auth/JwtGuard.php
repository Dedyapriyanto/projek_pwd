<?php
namespace App\Auth;
use App\Support\JwtService;
use Illuminate\Auth\GuardHelpers;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;

class JwtGuard implements Guard {
    use GuardHelpers;
    public function __construct(UserProvider $provider, protected Request $request) { $this->provider = $provider; }
    public function user() {
        if ($this->user) return $this->user;
        $token = $this->request->bearerToken();
        if (!$token) return null;
        try { $payload = JwtService::decode($token); } catch (\Throwable) { return null; }
        return $this->user = $this->provider->retrieveById($payload->sub);
    }
    public function validate(array $credentials = []) { return false; }
}