<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class PostalCode
 * 
 * @property int $id
 * @property string $country_code
 * @property string $postal_code
 * @property float $latitude
 * @property float $longitude
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models\Base
 */
class PostalCode extends Model
{
    const ID = 'id';
    const COUNTRY_CODE = 'country_code';
    const POSTAL_CODE = 'postal_code';
    const LATITUDE = 'latitude';
    const LONGITUDE = 'longitude';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';
    protected $table = 'tt_postal_codes';

    protected $casts = [
        self::ID => 'int',
        self::LATITUDE => 'float',
        self::LONGITUDE => 'float',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime'
    ];

    protected $fillable = [
        self::COUNTRY_CODE,
        self::POSTAL_CODE,
        self::LATITUDE,
        self::LONGITUDE
    ];
}
