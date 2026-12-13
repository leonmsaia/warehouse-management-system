<?php
namespace App\Http\Controllers\Warehouse;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;

class ProductImportController extends Controller {
    private const HEADERS=['sku','name','barcode','unit_of_measure','min_stock'];
    public function index() { $this->authorize('create products'); return view('catalog.products.import'); }
    public function template() { $this->authorize('create products'); return response(implode(';',self::HEADERS)."\n",200,['Content-Type'=>'text/csv; charset=UTF-8','Content-Disposition'=>'attachment; filename="productos.csv"']); }
    private function problems(array $rows): array {
        $errors=[]; $skus=[]; $barcodes=[];
        foreach ($rows as $row) {
            $line=$row['_line']; unset($row['_line']);
            $v=Validator::make($row,['sku'=>'required|string|max:255','name'=>'required|string|max:255','barcode'=>'nullable|string|max:255','unit_of_measure'=>'required|string|max:50','min_stock'=>'nullable|integer|min:0|max:2147483647']);
            if ($v->fails()) $errors[]="Línea $line: ".implode(' ', $v->errors()->all());
            foreach (['sku'=>&$skus,'barcode'=>&$barcodes] as $field=>&$seen) {
                $value=$row[$field] ?? null; if ($value===null || $value==='') continue;
                $key=mb_strtolower($value);
                if (isset($seen[$key])) $errors[]="Línea $line: $field duplicado en el archivo.";
                $seen[$key]=true;
                if (DB::table('products')->where($field,$value)->exists()) $errors[]="Línea $line: $field ya existe, incluso si está archivado.";
            } unset($seen);
        }
        return $errors;
    }
    public function preview(Request $request) {
        $this->authorize('create products'); $request->session()->forget('product_import');
        $request->validate(['file'=>'required|file|max:1024']);
        $file=fopen($request->file('file')->getRealPath(),'rb');
        $header=fgetcsv($file,0,';','"','\\');
        if (!$header) return back()->withErrors(['file'=>'El archivo está vacío.']);
        $header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
        if ($header!==self::HEADERS) return back()->withErrors(['file'=>'Encabezado inválido. Descargá la plantilla CSV separada por punto y coma.']);
        $rows=[]; $errors=[]; $line=1;
        while (($fields=fgetcsv($file,0,';','"','\\'))!==false) {
            $line++; if ($fields===[null]) continue;
            if (count($rows)>=1000) { $errors[]='El archivo supera 1000 filas.'; break; }
            if (count($fields)!==count(self::HEADERS)) { $errors[]="Línea $line: cantidad de columnas incorrecta."; continue; }
            if (!mb_check_encoding(implode('',$fields),'UTF-8')) { $errors[]="Línea $line: se requiere texto UTF-8."; continue; }
            $fields=array_map(fn($s)=>trim($s),$fields); $row=array_combine(self::HEADERS,$fields);
            $row['barcode']=$row['barcode']!==''?$row['barcode']:null; $row['min_stock']=$row['min_stock']!==''?$row['min_stock']:null;
            $row['_line']=$line; $rows[]=$row;
        } fclose($file);
        if (!$rows) $errors[]='No hay productos para importar.';
        $errors=array_merge($errors,$this->problems($rows));
        if (!$errors) $request->session()->put('product_import',$rows);
        return view('catalog.products.import',['rows'=>$rows,'problems'=>$errors]);
    }
    public function confirm(Request $request) {
        $this->authorize('create products'); $rows=$request->session()->get('product_import');
        if (!$rows) return redirect()->route('products.import')->withErrors(['file'=>'La vista previa venció o ya fue importada.']);
        try {
            $errors=DB::transaction(function() use ($rows) {
                $errors=$this->problems($rows); if ($errors) return $errors;
                foreach ($rows as $row) { unset($row['_line']); Product::create($row+['track_inventory'=>true,'is_active'=>true]); }
                return [];
            });
        } catch (QueryException $e) { return redirect()->route('products.import')->withErrors(['file'=>'No se pudo importar: revisá si algún código se creó al mismo tiempo. No se guardó ninguna fila.']); }
        if ($errors) { $request->session()->forget('product_import'); return redirect()->route('products.import')->withErrors(['file'=>implode(' ',array_slice($errors,0,5))]); }
        $request->session()->forget('product_import');
        return redirect()->route('products.index')->with('success',count($rows).' productos importados.');
    }
}
