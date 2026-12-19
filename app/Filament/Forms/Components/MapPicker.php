<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;

/**
 * Pemilih titik di peta (Leaflet + OpenStreetMap). Tanpa API key.
 * Cari alamat, klik peta, atau geser pin. Mengisi field latitude/longitude/radius/alamat di form yang sama.
 */
class MapPicker extends Field
{
    protected string $view = 'filament.forms.components.map-picker';

    protected string $latitudeField = 'latitude';

    protected string $longitudeField = 'longitude';

    protected ?string $radiusField = null;

    protected ?string $addressField = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dehydrated(false);
        $this->label('Pilih Lokasi di Peta');
    }

    public function latitudeField(string $name): static
    {
        $this->latitudeField = $name;

        return $this;
    }

    public function longitudeField(string $name): static
    {
        $this->longitudeField = $name;

        return $this;
    }

    public function radiusField(?string $name): static
    {
        $this->radiusField = $name;

        return $this;
    }

    public function addressField(?string $name): static
    {
        $this->addressField = $name;

        return $this;
    }

    public function getLatitudeField(): string
    {
        return $this->latitudeField;
    }

    public function getLongitudeField(): string
    {
        return $this->longitudeField;
    }

    public function getRadiusField(): ?string
    {
        return $this->radiusField;
    }

    public function getAddressField(): ?string
    {
        return $this->addressField;
    }
}
