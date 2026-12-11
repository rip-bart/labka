<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/Models/User.php';
require_once __DIR__ . '/../app/Models/Event.php';
require_once __DIR__ . '/../app/Models/Registration.php';

final class ValidationTest extends TestCase
{
    public function testValidRegistrationPasses(): void
    {
        [, $errors] = validateRegistration(['name' => 'Айгерим', 'email' => 'a@example.kz', 'password' => 'Passw0rd1', 'password_confirm' => 'Passw0rd1']);
        $this->assertSame([], $errors);
    }

    public function testShortPasswordFails(): void
    {
        [, $errors] = validateRegistration(['name' => 'Ай', 'email' => 'a@example.kz', 'password' => 'abc123', 'password_confirm' => 'abc123']);
        $this->assertArrayHasKey('password', $errors);
    }

    public function testBadEmailFails(): void
    {
        [, $errors] = validateRegistration(['name' => 'Test', 'email' => 'student-at-example', 'password' => 'Passw0rd1', 'password_confirm' => 'Passw0rd1']);
        $this->assertArrayHasKey('email', $errors);
    }

    public function testValidEventPasses(): void
    {
        [$d, $errors] = eventValidate(['title' => 'Хакатон', 'description' => 'Описание', 'location' => 'Алматы',
            'starts_at' => '2027-05-01T10:00', 'capacity' => '50', 'price' => '0', 'status' => 'published']);
        $this->assertSame([], $errors);
        $this->assertSame('2027-05-01 10:00:00', $d['starts_at']);
        $this->assertSame(50, $d['capacity']);
    }

    public function testInvalidEventFails(): void
    {
        [, $errors] = eventValidate(['title' => 'A', 'capacity' => '0', 'price' => '-5', 'status' => 'hacked']);
        foreach (['title', 'description', 'location', 'starts_at', 'capacity', 'price', 'status'] as $field) {
            $this->assertArrayHasKey($field, $errors);
        }
    }

    public function testPhoneValidation(): void
    {
        $this->assertTrue(validatePhone('+7 701 111 22 33'));
        $this->assertTrue(validatePhone(''));
        $this->assertFalse(validatePhone('<script>'));
    }
}
