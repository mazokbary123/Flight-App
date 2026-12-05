<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Example ActiveRecord model for the posts table.
 *
 * @property int         $id
 * @property string      $title
 * @property string|null $content
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Post extends BaseModel
{
    protected static function tableName(): string
    {
        return 'posts';
    }
}
