<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    protected $table = 'skills';
    public $timestamps = false;

    /** Urutan tampil: Passive, Skill 1, Skill 2, Skill 3, Ultimate. */
    private const ORDER = ['Passive' => 0, 'Skill 1' => 1, 'Skill 2' => 2, 'Skill 3' => 3, 'Ultimate' => 4];

    /** "Skill 1 (Bentuk 2)" => "Bentuk 2"; skill biasa => null (bentuk utama). */
    public function formName(): ?string
    {
        return preg_match('/\(([^)]+)\)\s*$/', $this->skill_slot, $m) ? $m[1] : null;
    }

    /** "Skill 1 (Bentuk 2)" => "Skill 1" */
    public function baseSlot(): string
    {
        return trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $this->skill_slot));
    }

    /** Huruf kecil untuk placeholder ikon saat gambar tidak ada: P, 1, 2, 3, U. */
    public function iconLetter(): string
    {
        return match ($this->baseSlot()) {
            'Passive' => 'P',
            'Ultimate' => 'U',
            default => preg_replace('/\D/', '', $this->baseSlot()) ?: '?',
        };
    }

    public function sortKey(): int
    {
        return self::ORDER[$this->baseSlot()] ?? 9;
    }

    /** Rapikan spasi ganda sisa dari data sumber, newline tetap dipertahankan. */
    public function cleanDescription(): string
    {
        return trim(preg_replace('/[ \t]{2,}/', ' ', (string) $this->description));
    }

    public function cooldownText(): ?string
    {
        return $this->cooldown === null || $this->cooldown === '' ? null : $this->cooldown . 's';
    }

    /** "45" => "45 Mana"; "20 Energy" tetap apa adanya. */
    public function costText(): ?string
    {
        if ($this->mana_cost === null || $this->mana_cost === '') {
            return null;
        }

        return is_numeric($this->mana_cost) ? $this->mana_cost . ' Mana' : $this->mana_cost;
    }
}
