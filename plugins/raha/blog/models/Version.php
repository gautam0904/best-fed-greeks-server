<?php namespace RAHA\Blog\Models;

use Model;

/**
 * version Model
 */
class Version extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'raha_blog_versions';

    /**
     * @var array Guarded fields
     */
    protected $guarded = [];

    /**
     * @var array Fillable fields
     */
    protected $fillable = ['*'];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [];
    public $belongsTo = ['post' => ['RAHA\Blog\Models\Post']];
    public $belongsToMany = [];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];
}
