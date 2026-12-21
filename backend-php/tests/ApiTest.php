<?php
use PHPUnit\Framework\TestCase;

class ApiTest extends TestCase
{
    public function testRegisterLoginPredictAndList(): void
    {
        $api = new Api(new PDO('sqlite::memory:'), fn (array $in) => [200, ['label' => 'Low', 'probability' => 0.2]]);
        $user = ['email' => 'a@b.com', 'password' => 'secret123'];
        $this->assertSame(401, $api->handle('POST', '/api/predict', [])[0]);
        $this->assertSame(201, $api->handle('POST', '/api/register', $user)[0]);
        $this->assertSame(409, $api->handle('POST', '/api/register', $user)[0]);
        $token = $api->handle('POST', '/api/login', $user)[1]['token'];
        $this->assertSame(200, $api->handle('POST', '/api/predict', ['BMI' => 25], $token)[0]);
        $this->assertCount(1, $api->handle('GET', '/api/records', [], $token)[1]);
    }
}
