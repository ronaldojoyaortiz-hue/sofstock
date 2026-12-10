<?php

namespace Tests\Unit;

use App\Support\ListSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ListSearchTestRecord extends Model
{
    protected $table = 'list_search_test_records';

    public $timestamps = false;

    protected $guarded = [];
}

class ListSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('list_search_test_records', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('document')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('list_search_test_records');

        parent::tearDown();
    }

    public function test_it_filters_by_exact_id_when_selected(): void
    {
        ListSearchTestRecord::create(['id' => 40, 'name' => 'Ana', 'email' => 'ana@example.com']);
        ListSearchTestRecord::create(['id' => 41, 'name' => 'Luis', 'email' => 'luis@example.com']);

        $query = ListSearchTestRecord::query();
        ListSearch::apply($query, ['buscar' => '40', 'buscar_por' => 'id'], [
            'nombre' => 'name',
            'correo' => 'email',
        ]);

        $this->assertSame([40], $query->pluck('id')->all());
    }

    public function test_it_only_searches_the_selected_text_field(): void
    {
        ListSearchTestRecord::create(['name' => 'Ana', 'email' => 'ana@example.com']);
        ListSearchTestRecord::create(['name' => 'Luis', 'email' => 'ana@company.com']);

        $query = ListSearchTestRecord::query();
        ListSearch::apply($query, ['buscar' => 'Ana', 'buscar_por' => 'nombre'], [
            'nombre' => 'name',
            'correo' => 'email',
        ]);

        $this->assertSame(['Ana'], $query->pluck('name')->all());
    }

    public function test_it_searches_all_fields_by_each_term_and_matches_exact_id(): void
    {
        ListSearchTestRecord::create(['id' => 40, 'name' => 'Arroz', 'email' => 'ventas@example.com']);
        ListSearchTestRecord::create(['id' => 41, 'name' => 'Ana', 'email' => 'lopez@example.com']);
        ListSearchTestRecord::create(['id' => 42, 'name' => 'Luis', 'email' => 'luis@example.com', 'document' => '12345']);

        $byName = ListSearchTestRecord::query();
        ListSearch::apply($byName, ['buscar' => 'Arroz'], [
            'nombre' => 'name',
            'correo' => 'email',
            'documento' => 'document',
        ]);
        $this->assertSame([40], $byName->pluck('id')->all());

        $byId = ListSearchTestRecord::query();
        ListSearch::apply($byId, ['buscar' => '40'], [
            'nombre' => 'name',
            'correo' => 'email',
            'documento' => 'document',
        ]);
        $this->assertSame([40], $byId->pluck('id')->all());

        $byMultipleTerms = ListSearchTestRecord::query();
        ListSearch::apply($byMultipleTerms, ['buscar' => 'Ana Lopez'], [
            'nombre' => 'name',
            'correo' => 'email',
            'documento' => 'document',
        ]);
        $this->assertSame([41], $byMultipleTerms->pluck('id')->all());

        $byDocument = ListSearchTestRecord::query();
        ListSearch::apply($byDocument, ['buscar' => '12345'], [
            'nombre' => 'name',
            'correo' => 'email',
            'documento' => 'document',
        ]);
        $this->assertSame([42], $byDocument->pluck('id')->all());
    }

    public function test_it_searches_users_by_email_in_all_fields_mode(): void
    {
        ListSearchTestRecord::create(['name' => 'Ana', 'email' => 'ana.gomez@example.com']);
        ListSearchTestRecord::create(['name' => 'Luis', 'email' => 'luis@example.com']);

        $query = ListSearchTestRecord::query();
        ListSearch::apply($query, ['buscar' => 'ana.gomez@example.com'], [
            'nombre' => 'name',
            'correo' => 'email',
            'documento' => 'document',
        ]);

        $this->assertSame(['Ana'], $query->pluck('name')->all());
    }

    public function test_it_rejects_non_numeric_values_for_id_search(): void
    {
        $this->expectException(ValidationException::class);

        ListSearch::apply(ListSearchTestRecord::query(), [
            'buscar' => 'Ana',
            'buscar_por' => 'id',
        ], ['nombre' => 'name']);
    }
}
