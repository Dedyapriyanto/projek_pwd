<?php

namespace App\Auth;

use App\Support\JwtService;
use Illuminate\Auth\GuardHelpers;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;

class JwtGuard implements Guard
{
    use GuardHelpers;

    protected ?object $payload = null;

    public function __construct(
        UserProvider $provider,
        protected Request $request
    ) {
        $this->provider = $provider;
    }

    /**
     * Mengambil pengguna dari token JWT.
     */
    public function user()
    {
        if ($this->user) {
            return $this->user;
        }

        $token = $this->request->bearerToken();

        if (!$token) {
            return null;
        }

        try {
            $payload = JwtService::decode($token);
        } catch (\Throwable $e) {
            return null;
        }

        $user = $this->provider->retrieveById($payload->sub);

        if ($user) {
            $this->payload = $payload;
        }

        return $this->user = $user;
    }

    /**
     * Mengambil payload JWT.
     */
    public function payload(): ?object
    {
        $this->user();

        return $this->payload;
    }

    /**
     * Validasi kredensial.
     */
    public function validate(array $credentials = [])
    {
        return false;
    }

    /**
     * Mengganti request dan membersihkan cache guard.
     */
    public function setRequest(Request $request): static
    {
        $this->request = $request;
        $this->user = null;
        $this->payload = null;

        return $this;
    }
}
