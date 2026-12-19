<?php

namespace App\Http\Controllers;

use App\Models\PageTemplate;
use App\Services\TemplatePackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TemplateImportController extends Controller
{
    public function store(Request $request, TemplatePackage $package)
    {
        $data = $request->validate([
            'category' => ['required', 'in:personal,cafe'],
            'name' => ['required', 'string', 'max:60', Rule::unique('page_templates')->where('category', $request->string('category')->toString())],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
            'archive' => ['required', 'file', 'extensions:zip', 'max:5120'],
        ]);
        $key = (string) Str::uuid();
        try {
            $package->import($data['archive'], $key);
            $template = new PageTemplate([
                'name' => $data['name'], 'category' => $data['category'], 'layout' => 'imported', 'palette' => 'iris',
                'price_minor' => (int) round($data['price'] * 100), 'available' => false,
            ]);
            $template->package_id = $key;
            $template->save();
        } catch (\Throwable $e) {
            Storage::disk('local')->deleteDirectory("templates/$key");
            throw $e;
        }

        return to_route('admin.templates.edit', $template)->with('saved', 'Imported as hidden. Preview the page before making it available.');
    }

    public function asset(string $key, string $file)
    {
        $type = TemplatePackage::TYPES[pathinfo($file, PATHINFO_EXTENSION)] ?? null;
        $disk = Storage::disk('local');
        $path = "templates/$key/$file";
        abort_unless($type && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $type, 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
