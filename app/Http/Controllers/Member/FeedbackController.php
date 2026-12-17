<?php
namespace App\Http\Controllers\Member;
use App\Http\Controllers\Controller;
use App\Services\SupportFeedbackService as Support;
use App\Support\PublicReference;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
final class FeedbackController extends Controller {
    public function index(Request $r,Support $s){$s->scope($r->user(),false);return view('member.feedback.index',['key'=>PublicReference::uuid(),'draft'=>[]]);}
    public function throttled(Request $r,array $headers){
        app(Support::class)->scope($r->user(),false);
        $message='Feedback belum dapat dikirim karena terlalu banyak percobaan pengiriman. Silakan coba lagi nanti.';
        $headers['Cache-Control']='private, no-store';
        if($r->expectsJson())return response()->json(['message'=>$message],429,$headers);
        $draft=[];
        foreach(['category'=>32,'area'=>32,'subject'=>120,'body'=>2000] as $field=>$max){
            $value=$r->input($field);
            if(is_string($value))$draft[$field]=mb_substr($value,0,$max,'UTF-8');
        }
        return response()->view('member.feedback.index',[
            'key'=>PublicReference::isUuid($r->input('submission_key'))?$r->input('submission_key'):PublicReference::uuid(),
            'draft'=>$draft,'feedbackThrottleMessage'=>$message,
        ],429,$headers);
    }
    public function store(Request $r,Support $s){
        $s->scope($r->user(),false);
        try{$s->create($r->user(),(int)$r->session()->get('siapegawai_admin_security_version',0),$r->all());}
        catch(ValidationException $e){$draft=array_filter($r->only(['category','area','subject','body']), 'is_string');return response()->view('member.feedback.index',['key'=>PublicReference::isUuid($r->input('submission_key'))?$r->input('submission_key'):PublicReference::uuid(),'draft'=>$draft,'feedbackErrors'=>$e->errors()],422);}
        catch(\Illuminate\Database\QueryException){abort(503,'Penyimpanan feedback belum tersedia.');}
        return redirect()->route('member.feedback.index')->with('feedback_received',true);
    }
}
