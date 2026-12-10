<?php

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Config extends Model
{
    use HasFactory;

    protected $table = 'config';

    protected $fillable = [
        'status',
        'init_date',
        'app_name',
        'social_name',
        'alias_name',
        'slug',
        'cnpj',
        'domain',
        'subdomain',
        'template',

        // Imagens
        'logo',
        'logo_admin',
        'logo_footer',
        'favicon',
        'metaimg',
        'imgheader',
        'watermark',

        // contact
        'phone',
        'cell_phone',
        'whatsapp',
        'telegram',
        'email',
        'additional_email',

        // Address
        'display_address', 'zipcode', 'street', 'number', 'complement', 'neighborhood', 'state', 'city',

        // Social
        'facebook', 'twitter', 'instagram', 'youtube', 'linkedin',
        'youtube_channel_name', 'next_transmission_at',

        // Seo
        'information', 
        'privacy_policy',
        'terms_conditions',
        'cookies_preference',
        'maps_google', 
        'metatags', 'rss', 
        'rss_data', 
        'sitemap', 
        'sitemap_data',
        'donations_enabled',
        'maintenance_mode',
        'maintenance_message',
        'maintenance_until',
        'analytics_id'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'status' => 'boolean',
        'donations_enabled' => 'boolean',
        'maintenance_mode' => 'boolean',
        'init_date' => 'date',
        'rss_data' => 'date',
        'sitemap_data' => 'date',
        'next_transmission_at' => 'datetime',
        'maintenance_until' => 'datetime',
    ];

    /**
     * Mutators
     */
    public function setWhatsappAttribute($value)
    {
        $this->attributes['whatsapp'] = (! empty($value) ? $this->clearField($value) : null);
    }

    private function clearField(?string $param)
    {
        if (empty($param)) {
            return null;
        }

        return str_replace(['.', '-', '/', '(', ')', ' '], '', $param);
    }

    /**
     * Helpers de imagem
     */
    public function getmetaimg()
    {
        return Uploads::url($this->metaimg);
    }

    public function getlogo()
    {
        return Uploads::url($this->logo);
    }

    public function getlogoadmin()
    {
        return Uploads::url($this->logo_admin);
    }

    public function getfaveicon()
    {
        return Uploads::url($this->favicon);
    }

    public function getwatermark()
    {
        return Uploads::url($this->watermark);
    }

    public function getheadersite()
    {
        return Uploads::url($this->imgheader);
    }
}
