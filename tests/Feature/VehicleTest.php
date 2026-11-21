<?php

namespace Tests\Feature;

use App\Models\TravelPackage;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'administrator']);
    }

    private function makeVehicle(array $attrs = []): Vehicle
    {
        return Vehicle::create(array_merge([
            'nama' => 'Hiace Commuter',
            'tipe' => 'Hiace',
            'kapasitas' => 14,
        ], $attrs));
    }

    private function makePackage(array $attrs = []): TravelPackage
    {
        return TravelPackage::create(array_merge([
            'nama_paket' => 'Paket Uji',
            'kategori' => 'open_trip',
            'harga_per_orang' => 1000000,
            'is_active' => true,
        ], $attrs));
    }

    public function test_admin_can_create_vehicle(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.vehicles.store'), [
                'nama' => 'Elf Long',
                'tipe' => 'Elf',
                'kapasitas' => 19,
            ])
            ->assertRedirect(route('admin.vehicles.index'));

        $this->assertDatabaseHas('ms_vehicles', [
            'nama' => 'Elf Long',
            'tipe' => 'Elf',
            'kapasitas' => 19,
        ]);
    }

    public function test_vehicle_name_is_required(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.vehicles.index'))
            ->post(route('admin.vehicles.store'), ['nama' => '', 'tipe' => 'Hiace'])
            ->assertRedirect(route('admin.vehicles.index'))
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('ms_vehicles', 0);
    }

    public function test_edit_updates_the_vehicle_and_all_packages_see_it(): void
    {
        $vehicle = $this->makeVehicle();
        $this->makePackage(['nama_paket' => 'Paket A', 'vehicle_id' => $vehicle->id]);
        $this->makePackage(['nama_paket' => 'Paket B', 'vehicle_id' => $vehicle->id]);

        $this->actingAs($this->admin())
            ->put(route('admin.vehicles.update', $vehicle), [
                'nama' => 'Hiace Commuter',
                'tipe' => 'Hiace',
                'kapasitas' => 16,
            ])
            ->assertRedirect(route('admin.vehicles.index'));

        // sekali edit, semua paket pemakai langsung melihat nilai baru
        $this->assertSame(16, $vehicle->fresh()->kapasitas);
        $this->assertSame(16, $this->makePackageQuery('Paket A')->vehicle->kapasitas);
        $this->assertSame(16, $this->makePackageQuery('Paket B')->vehicle->kapasitas);
    }

    public function test_delete_blocked_while_used_by_packages(): void
    {
        $vehicle = $this->makeVehicle();
        $this->makePackage(['vehicle_id' => $vehicle->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.vehicles.destroy', $vehicle))
            ->assertRedirect(route('admin.vehicles.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('ms_vehicles', ['id' => $vehicle->id]);
    }

    public function test_delete_works_when_unused(): void
    {
        $vehicle = $this->makeVehicle();

        $this->actingAs($this->admin())
            ->delete(route('admin.vehicles.destroy', $vehicle))
            ->assertRedirect(route('admin.vehicles.index'));

        $this->assertDatabaseMissing('ms_vehicles', ['id' => $vehicle->id]);
    }

    public function test_vehicle_page_renders_with_form_and_data(): void
    {
        $vehicle = $this->makeVehicle();

        $this->actingAs($this->admin())
            ->get(route('admin.vehicles.index'))
            ->assertOk()
            ->assertSee('Hiace Commuter')
            ->assertSee('Tambah Kendaraan')
            ->assertSee('Belum dipakai paket');
    }

    public function test_vehicle_detail_page_lists_using_packages(): void
    {
        $vehicle = $this->makeVehicle();
        $this->makePackage(['nama_paket' => 'Paket A', 'vehicle_id' => $vehicle->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('Hiace Commuter')
            ->assertSee('Dipakai oleh Paket')
            ->assertSee('Paket A');
    }

    public function test_vehicle_detail_page_shows_empty_state_when_unused(): void
    {
        $vehicle = $this->makeVehicle();

        $this->actingAs($this->admin())
            ->get(route('admin.vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('Belum ada paket yang memakai kendaraan ini');
    }

    public function test_package_form_shows_vehicle_dropdown(): void
    {
        $this->makeVehicle();

        $this->actingAs($this->admin())
            ->get(route('admin.packages.create'))
            ->assertOk()
            ->assertSee('Hiace Commuter');
    }

    public function test_package_can_be_assigned_a_vehicle(): void
    {
        $vehicle = $this->makeVehicle();

        $this->actingAs($this->admin())
            ->post(route('admin.packages.store'), [
                'nama_paket' => 'Paket Baru',
                'kategori' => 'open_trip',
                'harga_per_orang' => 500000,
                'vehicle_id' => $vehicle->id,
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package = TravelPackage::where('nama_paket', 'Paket Baru')->firstOrFail();
        $this->assertSame($vehicle->id, $package->vehicle_id);
        $this->assertSame('Hiace Commuter', $package->vehicle->nama);
    }

    public function test_package_rejects_unknown_vehicle(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.packages.create'))
            ->post(route('admin.packages.store'), [
                'nama_paket' => 'Paket Baru',
                'kategori' => 'open_trip',
                'harga_per_orang' => 500000,
                'vehicle_id' => 999,
            ])
            ->assertRedirect(route('admin.packages.create'))
            ->assertSessionHasErrors('vehicle_id');
    }

    /** Ambil paket berdasar nama — helper biar test edit tidak panjang. */
    private function makePackageQuery(string $nama): TravelPackage
    {
        return TravelPackage::where('nama_paket', $nama)->firstOrFail();
    }
}
