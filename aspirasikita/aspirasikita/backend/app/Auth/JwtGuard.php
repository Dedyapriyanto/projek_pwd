<?php
namespace App\Auth;
use App\Support\JwtService;
use Illuminate\Auth\GuardHelpers;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;

class JwtGuard implements Guard {
    use GuardHelpers;

    protected ?object $payload = null;

    public function __construct(UserProvider $provider, protected Request $request) { $this->provider = $provider; }

    public function user() {
        if ($this->user) return $this->user;
        $token = $this->request->bearerToken();
        if (!$token) return null;
        try { $payload = JwtService::decode($token); } catch (\Throwable) { return null; }
        $user = $this->provider->retrieveById($payload->sub);
        if ($user) $this->payload = $payload;
        return $this->user = $user;
    }

    /** Klaim JWT milik request saat ini (setelah user() berhasil). */
    public function payload(): ?object {
        $this->user();
        return $this->payload;
    }

    public function validate(array $credentials = []) { return false; }

    public function setRequest(Request $request): static {
        $this->request = $request;
        $this->user = null;
        $this->payload = null;
        return $this;
    }
}
