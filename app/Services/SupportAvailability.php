<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
final class SupportAvailability {
    public function ready():bool {
        if(!config('support.feedback_enabled'))return false;
        try{return Schema::hasColumns('support_feedback',['id','public_id','reference','user_id','category','area','subject','body','status','revision','restricted','submission_key','submission_hash','created_at','updated_at','closed_at']) && Schema::hasColumns('support_feedback_events',['id','feedback_id','actor_id','decision','kind','from_status','to_status','body','created_at']);}catch(\Throwable){return false;}
    }
    public function participant(?User $user):bool{return $user && $user->role==='participant' && $user->status==='active' && !config('pilot.mode') && $this->ready();}
    public function admin(?User $user):bool{return $user && $user->isAdmin() && $user->status==='active' && $this->ready();}
}
