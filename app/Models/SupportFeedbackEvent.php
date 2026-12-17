<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class SupportFeedbackEvent extends Model {
    protected static function booted():void {static::updating(fn()=>throw new \LogicException('Feedback event is immutable'));static::deleting(fn()=>throw new \LogicException('Feedback event is immutable'));}
    public $timestamps=false;
    protected $guarded=['*'];
    protected $hidden=['id','feedback_id','actor_id'];
    protected function casts():array{return ['created_at'=>'datetime'];}
}
