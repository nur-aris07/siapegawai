<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class SupportFeedback extends Model {
    protected $table='support_feedback';
    protected $guarded=['*'];
    protected $hidden=['id','user_id','submission_key','submission_hash','restricted','revision'];
    protected function casts():array {return ['restricted'=>'boolean','revision'=>'integer','closed_at'=>'datetime'];}
    protected static function booted():void {static::updating(function(self $f){if($f->isDirty(['public_id','reference','user_id','submission_key','submission_hash']))throw new \LogicException('Feedback identity is immutable');});}
    public function getRouteKeyName():string{return 'public_id';}
    public function events(){return $this->hasMany(SupportFeedbackEvent::class,'feedback_id');}
    public function owner(){return $this->belongsTo(User::class,'user_id');}
}
