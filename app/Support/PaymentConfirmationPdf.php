<?php

namespace App\Support;

/** Fixed-layout QA confirmation, using the standard PDF Type 1 fonts.
 * No browser process, external assets, temporary files or arbitrary HTML rendering.
 */
final class PaymentConfirmationPdf
{
    public static function filename(array $receipt): string
    {
        return 'konfirmasi-pembayaran-'.preg_replace('/[^A-Z0-9-]/','',(string)$receipt['reference']).'.pdf';
    }

    public static function render(array $receipt): string
    {
        if (($receipt['qa'] ?? false) !== true) {
            throw new \InvalidArgumentException('Only synthetic QA confirmations are supported.');
        }
        $stream='';
        $text=static function(float $x,float $y,string $value,int $size=11,bool $bold=false,string $color='0.09 0.14 0.23') use (&$stream): void {
            // Hex encoding prevents PDF syntax injection. ActualText preserves original Unicode
            // for copy/extraction even where the standard Latin font needs transliteration.
            $value=preg_replace('/[\x00-\x1f\x7f]/u',' ',$value)??'';
            $utf16=iconv('UTF-8','UTF-16BE',$value);
            $latin=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$value);
            if ($latin===false) $latin='';
            $stream.="/Span << /ActualText <FEFF".bin2hex($utf16===false?'':$utf16)."> >> BDC\n";
            $stream.="BT /".($bold?'F2':'F1')." $size Tf $color rg 1 0 0 1 $x $y Tm <".bin2hex($latin)."> Tj ET\nEMC\n";
        };
        $rect=static function(float $x,float $y,float $w,float $h,string $color) use (&$stream): void {
            $stream.="$color rg $x $y $w $h re f\n";
        };
        $wrap=static function(string $value,int $limit): array {
            $value=trim(preg_replace('/\s+/u',' ',$value)??'');
            $words=preg_split('/ /u',$value,-1,PREG_SPLIT_NO_EMPTY)?:[];
            $lines=[];$line='';
            // Bound width by bytes of the display encoding; conservative for Helvetica.
            $width=static fn($s)=>strlen(iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$s)?:$s);
            foreach($words as $word){
                if($width($word)>$limit){
                    if($line!==''){$lines[]=$line;$line='';}
                    foreach(preg_split('//u',$word,-1,PREG_SPLIT_NO_EMPTY)?:[] as $char){
                        if($line!==''&&$width($line.$char)>$limit){$lines[]=$line;$line='';}$line.=$char;
                    }
                }elseif($line!==''&&$width($line.' '.$word)>$limit){$lines[]=$line;$line=$word;}
                else $line.=($line===''?'':' ').$word;
            }
            if($line!=='')$lines[]=$line;
            return $lines?:['-'];
        };
        $navy='0.043 0.106 0.251';$muted='0.34 0.39 0.46';$gold='0.722 0.537 0.157';
        $pages=[];$start=static function(int $page) use(&$stream,$text,$rect,$navy,$gold,$muted):void{
            $stream='';$text(44,792,'SIAPEGAWAI',20,true,$navy);$rect(44,778,507,2,$gold);
            $text(44,749,$page===1?'Konfirmasi pembayaran':'Konfirmasi pembayaran (lanjutan)',22,true,$navy);
            $text(44,729,'SIMULASI QA - bukan kuitansi pembayaran nyata',11,true,$muted);
            $rect(44,47,507,1,$gold);$text(44,31,'SIAPEGAWAI | Dokumen pengujian internal',9,false,$muted);$text(514,31,(string)$page,9,false,$muted);
        };
        $start(1);
        $text(44,704,'Referensi: '.(string)$receipt['reference'],11,false,$muted);
        $rect(44,618,507,68,'0.96 0.97 0.98');$rect(44,618,3,68,$gold);
        $text(60,664,'Nominal quote (simulasi)',11,false,$muted);
        $text(60,637,'Rp'.number_format((int)$receipt['amount_idr'],0,',','.'),25,true,$navy);
        $date=(new \DateTimeImmutable((string)$receipt['confirmed_at']))->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i').' WIB';
        $facts=[['Peserta',(string)$receipt['participant']],['Paket',(string)$receipt['package'].' (versi '.(int)$receipt['version'].')'],['Masa akses',(int)$receipt['duration_days'].' hari'],['Metode pembayaran',(string)$receipt['method']],['Dikonfirmasi',$date],['Status','Verifikasi manual selesai (QA)']];
        $y=590;$page=1;
        foreach($facts as [$label,$value]){
            $lines=$wrap($value,32);$first=true;
            foreach($lines as $line){
                if($y<125){$pages[]=$stream;$start(++$page);$y=690;$first=true;}
                if($first){$text(44,$y,$label,11,true,$muted);$first=false;}
                $text(206,$y,$line);$y-=16;
            }
            $rect(44,$y-1,507,.6,'0.88 0.90 0.92');$y-=20;
        }
        if($y<150){$pages[]=$stream;$start(++$page);$y=690;}
        $rect(44,$y-55,507,57,'0.96 0.97 0.98');$rect(44,$y-55,3,57,$gold);
        $text(57,$y-15,'Tidak ada dana yang diterima atau ditagihkan.',11,true,$navy);
        $text(57,$y-33,'Dokumen berdasarkan snapshot pengajuan yang telah dikonfirmasi.',10,false,$muted);
        $pages[]=$stream;
        $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
        $kids=[];
        foreach($pages as $i=>$content){$pid=5+$i*2;$sid=$pid+1;$kids[]="$pid 0 R";
            $objects[$pid]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $sid 0 R >>";
            $objects[$sid]='<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream';}
        $objects[2]='<< /Type /Pages /Count '.count($pages).' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);
        $pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=[];
        foreach($objects as $id=>$object){$offsets[$id]=strlen($pdf);$pdf.="$id 0 obj\n$object\nendobj\n";}
        $xref=strlen($pdf);$size=count($objects)+1;$pdf.="xref\n0 $size\n0000000000 65535 f \n";
        foreach($offsets as $offset)$pdf.=sprintf("%010d 00000 n \n",$offset);
        return $pdf."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
