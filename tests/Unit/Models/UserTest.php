<?php

namespace Tests\Unit\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function testContainsValidFillableProperties()
    {
        $fillable = [
            'name',
            'email',
            'password',
            'role',
            'avatar',
        ];
        $model = new User();

        $this->assertEquals($fillable, $model->getFillable());
    }

    public function testUserHasManyBots()
    {
        $user = factory(User::class)->create();

        $this->assertInstanceOf(HasMany::class, $user->bots());
        $this->assertEquals('user_id', $user->bots()->getForeignKeyName());
    }

    public function testUserHasManyWebhooks()
    {
        $user = factory(User::class)->create();

        $this->assertInstanceOf(HasMany::class, $user->webhooks());
        $this->assertEquals('user_id', $user->webhooks()->getForeignKeyName());
    }

    public function testUserHasManyTemplates()
    {
        $user = factory(User::class)->create();

        $this->assertInstanceOf(HasMany::class, $user->templates());
        $this->assertEquals('user_id', $user->templates()->getForeignKeyName());
    }

    /**
     * test scope search
     *
     * @return void
     */
    public function testScopeSearch()
    {
        $perPage = config('paginate.perPage');
        $user = factory(User::class)->create();
        factory(User::class, 2)->create(['name' => 'abc']);

        $searchParams = [
            'name' => $user->name,
            'email' => $user->email,
        ];

        $result = User::search($searchParams, $perPage);

        $this->assertEquals(1, $result->count());
    }

    /**
     * test using softDeletes
     *
     * @return void
     */
    public function testUsingSoftDeleted()
    {
        $user = new User();

        $this->assertContains('deleted_at', $user->getDates());
    }

    public function test_search_ignores_case()
    {
        $user = factory(User::class)->create(['name' => 'Nguyen Van An', 'email' => 'An.Nguyen@Example.com']);
        factory(User::class)->create(['name' => 'Someone Else', 'email' => 'other@example.com']);

        $result = User::search(['name' => 'nguyen van', 'email' => 'an.nguyen@example'], 10);

        $this->assertEquals([$user->id], $result->pluck('id')->all());
    }

    public function test_search_ignores_accents_and_case()
    {
        $nguyen = factory(User::class)->create(['name' => 'Nguyễn Văn An', 'email' => 'an@example.com']);
        $dang = factory(User::class)->create(['name' => 'ĐẶNG THỊ BÌNH', 'email' => 'binh@example.com']);
        factory(User::class)->create(['name' => 'Someone Else', 'email' => 'other@example.com']);

        $search = function ($name) {
            return User::search(['name' => $name, 'email' => ''], 10)->pluck('id')->all();
        };

        $this->assertEquals([$nguyen->id], $search('nguyen van'));
        $this->assertEquals([$nguyen->id], $search('NGUYỄN VĂN'));
        $this->assertEquals([$nguyen->id], $search('nguyễn'));
        $this->assertEquals([$dang->id], $search('đặng thị'));
        $this->assertEquals([$dang->id], $search('Bình'));
    }

    public function test_search_folds_d_with_stroke_on_postgresql()
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('utf8mb4_unicode_ci on MySQL/MariaDB does not fold Đ to D.');
        }

        $dang = factory(User::class)->create(['name' => 'ĐẶNG THỊ BÌNH', 'email' => 'binh@example.com']);
        $dao = factory(User::class)->create(['name' => 'đào văn cường', 'email' => 'cuong@example.com']);

        $search = function ($name) {
            return User::search(['name' => $name, 'email' => ''], 10)->pluck('id')->all();
        };

        $this->assertEquals([$dang->id], $search('dang thi binh'));
        $this->assertEquals([$dao->id], $search('DAO VAN CUONG'));
    }
}
