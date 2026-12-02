<?php

namespace Tests\Feature;

use App\Enum\EstateMarketType;
use App\Http\Requests\EstateRequest;
use App\Models\Contact;
use App\Models\Estate;
use App\Models\Message;
use App\Models\Organization;
use App\Models\RealtorUser;
use App\Models\User;
use App\Scopes\EstateScope;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrganizationDataIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        foreach (['permissions', 'roles'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
            });
        }
        foreach (['model_has_permissions' => 'permission_id', 'model_has_roles' => 'role_id'] as $tableName => $key) {
            Schema::create($tableName, function (Blueprint $table) use ($key) {
                $table->integer($key);
                $table->integer('model_id');
                $table->string('model_type');
            });
        }
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->integer('role_id');
            $table->integer('permission_id');
        });
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('organization_id')->nullable();
            $table->integer('realtor_user_id')->nullable();
            $table->boolean('is_organization_admin')->default(false);
        });
        Schema::create('realtor_user', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('contact_id')->nullable();
            $table->integer('created_by')->nullable();
        });
        Schema::create('contact', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('created_by')->nullable();
            $table->integer('contact_type_id')->default(1);
        });
        Schema::create('estate', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('market_type');
            $table->integer('estate_status_id');
            $table->integer('agent_id')->nullable();
            $table->integer('created_by')->nullable();
            $table->integer('seller_id')->nullable();
            $table->integer('buyer_id')->nullable();
        });
        Schema::create('message', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('estate_id')->nullable();
            $table->integer('recipient_id')->nullable();
        });
        Schema::create('estate_document', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('estate_id');
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        DB::table('organizations')->insert([['id' => 1], ['id' => 2]]);
        DB::table('users')->insert([
            ['id' => 1, 'organization_id' => 1, 'realtor_user_id' => 10, 'is_organization_admin' => true],
            ['id' => 2, 'organization_id' => 2, 'realtor_user_id' => 20, 'is_organization_admin' => true],
            ['id' => 3, 'organization_id' => null, 'realtor_user_id' => null, 'is_organization_admin' => false],
        ]);
        DB::table('realtor_user')->insert([
            ['id' => 10, 'contact_id' => 205, 'created_by' => 1],
            ['id' => 20, 'contact_id' => 202, 'created_by' => 2],
            ['id' => 30, 'contact_id' => null, 'created_by' => 1],
        ]);
        DB::table('contact')->insert([
            ['id' => 201, 'created_by' => 1],
            ['id' => 202, 'created_by' => 2],
            ['id' => 203, 'created_by' => 3],
            ['id' => 205, 'created_by' => 2],
            ['id' => 206, 'created_by' => 2],
            ['id' => 207, 'created_by' => null],
        ]);
        DB::table('estate')->insert([
            ['id' => 101, 'market_type' => EstateMarketType::SECONDARY->value, 'estate_status_id' => 1, 'agent_id' => 10, 'created_by' => 1, 'seller_id' => 203],
            ['id' => 102, 'market_type' => EstateMarketType::SECONDARY->value, 'estate_status_id' => 1, 'agent_id' => 20, 'created_by' => 2, 'seller_id' => 202],
            ['id' => 103, 'market_type' => EstateMarketType::SECONDARY->value, 'estate_status_id' => 1, 'agent_id' => null, 'created_by' => 1, 'seller_id' => null],
            ['id' => 104, 'market_type' => EstateMarketType::SECONDARY->value, 'estate_status_id' => 1, 'agent_id' => null, 'created_by' => 2, 'seller_id' => null],
            ['id' => 105, 'market_type' => EstateMarketType::SECONDARY->value, 'estate_status_id' => 1, 'agent_id' => 30, 'created_by' => 1, 'seller_id' => null],
        ]);
        DB::table('estate')->where('id', 101)->update(['buyer_id' => 206]);
        DB::table('estate')->whereIn('id', [103, 104])->update(['buyer_id' => 207]);
        DB::table('message')->insert([
            ['id' => 1, 'estate_id' => 101, 'recipient_id' => 10],
            ['id' => 2, 'estate_id' => 102, 'recipient_id' => 20],
            ['id' => 3, 'estate_id' => null, 'recipient_id' => 10],
            ['id' => 4, 'estate_id' => null, 'recipient_id' => 20],
        ]);
        DB::table('estate_document')->insert([
            ['id' => 1, 'estate_id' => 101],
            ['id' => 2, 'estate_id' => 102],
        ]);
    }

    public function test_company_user_only_queries_own_company_data_and_direct_ids_are_hidden(): void
    {
        $this->actingAs(User::findOrFail(1));

        $this->assertSame([101, 103, 105], Estate::query()->orderBy('id')->pluck('id')->all());
        $this->assertNull(Estate::find(102));
        $this->assertSame([201, 203, 205], Contact::query()->orderBy('id')->pluck('id')->all());
        $this->assertNull(Contact::find(202));
        $this->assertNull(Contact::find(206));
        $this->assertSame([10, 30], RealtorUser::query()->orderBy('id')->pluck('id')->all());
        $this->assertNull(RealtorUser::find(20));
        $this->assertSame([1, 3], Message::query()->orderBy('id')->pluck('id')->all());
        $this->assertNull(Message::find(2));
    }

    public function test_other_company_and_system_user_have_their_expected_visibility(): void
    {
        $this->actingAs(User::findOrFail(2));
        $this->assertSame([102, 104], Estate::query()->orderBy('id')->pluck('id')->all());
        $this->assertSame([202, 206], Contact::query()->orderBy('id')->pluck('id')->all());
        $this->assertSame([2, 4], Message::query()->orderBy('id')->pluck('id')->all());

        $this->actingAs(User::findOrFail(3));
        $this->assertSame([101, 102, 103, 104, 105], Estate::query()->orderBy('id')->pluck('id')->all());
        $this->assertCount(6, Contact::all());
        $this->assertCount(3, RealtorUser::all());
        $this->assertCount(4, Message::all());
    }

    public function test_roles_and_direct_permissions_do_not_override_company_ownership(): void
    {
        $user = User::findOrFail(1);
        $role = Role::create(['name' => 'Office operator', 'guard_name' => 'web']);
        foreach (['View Estate', 'Edit Estate', 'Delete Estate', 'View Professional', 'Edit Professional', 'Delete Professional',
            'View Organization', 'Edit Organization', 'View Message', 'Edit Message', 'Delete Message', 'View Activity'] as $ability) {
            $role->givePermissionTo(Permission::create(['name' => $ability, 'guard_name' => 'web']));
        }
        $user->assignRole($role);
        foreach (['View Contact', 'Edit Contact', 'Delete Contact', 'View User', 'Edit User'] as $ability) {
            $user->givePermissionTo(Permission::create(['name' => $ability, 'guard_name' => 'web']));
        }
        $this->actingAs($user);

        $foreignEstate = Estate::withoutGlobalScope(EstateScope::class)->findOrFail(102);
        $foreignContact = Contact::withoutGlobalScope('organization')->findOrFail(202);
        $foreignProfessional = RealtorUser::withoutGlobalScope('organization')->findOrFail(20);
        $foreignMessage = Message::withoutGlobalScope('organization')->findOrFail(2);

        $this->assertTrue($user->can('Edit Estate'));
        $this->assertTrue($user->can('View Contact'));
        foreach ([$foreignEstate, $foreignContact, $foreignProfessional, $foreignMessage] as $record) {
            $this->assertFalse($user->can('view', $record));
            $this->assertFalse($user->can('update', $record));
            $this->assertFalse($user->can('delete', $record));
        }
        $this->assertFalse($user->can('view', User::findOrFail(2)));
        $this->assertFalse($user->can('view', Organization::findOrFail(2)));
        $this->assertTrue($user->can('view', User::findOrFail(1)));
        $this->assertTrue($user->can('view', Organization::findOrFail(1)));
        $this->assertFalse($user->can('viewAll', Contact::class));
        $this->assertFalse($user->can('update', User::class));
        $this->assertFalse($user->can('update', Organization::class));
        $this->assertFalse($user->can('view', \App\Models\Role::class));
        $this->assertFalse($user->can('view', \Backpack\ActivityLog\Models\ActivityLog::class));

        $this->assertTrue($user->can('update', Estate::findOrFail(101)));
        $this->assertTrue($user->can('update', Contact::findOrFail(201)));
        $this->assertTrue($user->can('update', RealtorUser::findOrFail(10)));
        $this->assertTrue($user->can('update', Message::findOrFail(1)));
        $this->assertSame([101, 103, 105], Estate::query()->orderBy('id')->pluck('id')->all());
        $this->assertSame([201, 203, 205], Contact::query()->orderBy('id')->pluck('id')->all());

        foreach (['estate', 'house', 'land', 'commercial', 'townhouse'] as $route) {
            $this->getJson('/admin/'.$route.'/102/show')->assertNotFound();
        }
        $this->getJson('/admin/seller/202/show')->assertNotFound();
        $this->getJson('/admin/professional/20/show')->assertNotFound();
        $this->getJson('/admin/message/2/show')->assertNotFound();
        $this->getJson('/admin/user/2/show')->assertNotFound();
        $this->getJson('/admin/organization/2/show')->assertNotFound();
    }

    public function test_foreign_agent_id_is_rejected_on_listing_submission(): void
    {
        $this->actingAs(User::findOrFail(1));

        $request = EstateRequest::create('/admin/estate', 'POST', ['agent' => 20, 'seller_id' => 206]);
        $validator = Validator::make($request->all(), []);
        $request->withValidator($validator);
        $this->assertTrue($validator->fails());
        $this->assertNotEmpty($validator->errors()->get('agent'));
        $this->assertNotEmpty($validator->errors()->get('seller_id'));

        $request = EstateRequest::create('/admin/estate', 'POST', ['agent' => 10]);
        $validator = Validator::make($request->all(), []);
        $request->withValidator($validator);
        $this->assertFalse($validator->fails());
    }

    public function test_photo_change_endpoint_cannot_modify_another_company_estate(): void
    {
        $this->actingAs(User::findOrFail(1));

        $this->postJson('/admin/estate/2/publish-estate-document')->assertNotFound();
        $this->assertDatabaseHas('estate_document', ['id' => 2, 'is_public' => false]);
        $this->postJson('/admin/estate/1/publish-estate-document')->assertOk();
        $this->assertDatabaseHas('estate_document', ['id' => 1, 'is_public' => true]);
    }

    public function test_company_members_need_write_permissions_even_for_their_company_records(): void
    {
        $user = User::findOrFail(1);
        $user->is_organization_admin = false;
        $this->actingAs($user);

        foreach (['estate', 'house', 'land', 'commercial', 'townhouse'] as $route) {
            $this->deleteJson('/admin/'.$route.'/101')->assertForbidden();
        }
        $this->deleteJson('/admin/seller/201')->assertForbidden();
        $this->assertDatabaseHas('estate', ['id' => 101]);
        $this->assertDatabaseHas('contact', ['id' => 201]);
    }

    public function test_raw_permission_tables_and_unscoped_admin_routes_reject_company_users(): void
    {
        $this->actingAs(User::findOrFail(1));

        foreach (['permission', 'model-has-permission', 'model-has-role', 'role-has-permission',
            'realtor-user', 'estate-rent-contract', 'activity-log', 'activity-log/causer', 'activity-log/subject'] as $route) {
            $this->getJson('/admin/'.$route)->assertForbidden();
        }
    }
}
