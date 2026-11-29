<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hero extends Model
{
    protected $table = 'heroes';
    public $timestamps = false;

    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class, 'hero_id');
    }

    /** Lane dipecah: "Jungler/EXP Lane" => ["Jungler", "EXP Lane"] */
    public function laneList(): array
    {
        return $this->splitList($this->lane);
    }

    /** Specialty dipecah: "Burst/Charge" => ["Burst", "Charge"] */
    public function specialtyList(): array
    {
        return $this->splitList($this->specialty);
    }

    /** Mana kosong / 0 berarti hero memakai energi atau tidak punya mana. */
    public function manaText(): string
    {
        return $this->mana_base ? number_format($this->mana_base) : '—';
    }

    private function splitList(?string $text): array
    {
        return array_values(array_filter(array_map('trim', explode('/', (string) $text))));
    }
}
