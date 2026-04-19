<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Kategori;
use App\Models\FotoProduk;
use App\Helpers\ImageHelper;

class ProdukController extends Controller
{
    public function index()
    {
        return view('backend.v_produk.index', [
            'judul' => 'Data Produk',
            'index' => Produk::orderBy('updated_at', 'desc')->get()
        ]);
    }

    public function create()
    {
        return view('backend.v_produk.create', [
            'judul' => 'Tambah Produk',
            'kategori' => Kategori::orderBy('nama_kategori', 'asc')->get()
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'kategori_id' => 'required',
            'nama_produk' => 'required|max:255|unique:produk',
            'detail' => 'required',
            'harga' => 'required',
            'berat' => 'required',
            'stok' => 'required',
            'foto' => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
        ]);

        $validatedData['user_id'] = auth()->id();
        $validatedData['status'] = 0;

        if ($request->hasFile('foto')) {
            $validatedData['foto'] = $this->processImage($request->file('foto'));
        }

        Produk::create($validatedData);

        return redirect()->route('backend.produk.index')
            ->with('success', 'Data berhasil tersimpan');
    }

    public function show($id)
    {
        $produk = Produk::with('fotoproduk')->findOrFail($id);
        $kategori = Kategori::orderBy('nama_kategori', 'asc')->get();

        return view('backend.v_produk.show', [
            'judul' => 'Detail Produk',
            'show' => $produk,
            'kategori' => $kategori
        ]);
    }

    public function edit($id)
    {
        return view('backend.v_produk.edit', [
            'judul' => 'Ubah Produk',
            'edit' => Produk::findOrFail($id),
            'kategori' => Kategori::orderBy('nama_kategori', 'asc')->get()
        ]);
    }

    public function update(Request $request, $id)
    {
        $produk = Produk::findOrFail($id);

        $validatedData = $request->validate([
            'nama_produk' => 'required|max:255|unique:produk,nama_produk,' . $id,
            'kategori_id' => 'required',
            'status' => 'required',
            'detail' => 'required',
            'harga' => 'required',
            'berat' => 'required',
            'stok' => 'required',
            'foto' => 'image|mimes:jpeg,jpg,png,gif|max:1024'
        ]);

        $validatedData['user_id'] = auth()->id();

        if ($request->hasFile('foto')) {
            $this->deleteOldImages($produk->foto);
            $validatedData['foto'] = $this->processImage($request->file('foto'));
        }

        $produk->update($validatedData);

        return redirect()->route('backend.produk.index')
            ->with('success', 'Data berhasil diperbaharui');
    }

    public function destroy($id)
    {
        $produk = Produk::findOrFail($id);

        $this->deleteOldImages($produk->foto);

        $fotos = FotoProduk::where('produk_id', $id)->get();
        foreach ($fotos as $f) {
            $this->deleteStoredFile($f->foto);
            $f->delete();
        }

        $produk->delete();

        return redirect()->route('backend.produk.index')
            ->with('success', 'Data berhasil dihapus');
    }

    public function storeFoto(Request $request)
    {
        $request->validate([
            'produk_id' => 'required|exists:produk,id',
            'foto_produk.*' => 'image|mimes:jpeg,jpg,png,gif|max:1024',
        ]);

        if ($request->hasFile('foto_produk')) {
            foreach ($request->file('foto_produk') as $file) {
                FotoProduk::create([
                    'produk_id' => $request->produk_id,
                    'foto' => $this->processSinglePhoto($file),
                ]);
            }
        }

        return redirect()->route('backend.produk.show', $request->produk_id)
            ->with('success', 'Foto berhasil ditambahkan.');
    }

    public function destroyFoto($id)
    {
        $foto = FotoProduk::findOrFail($id);
        $produkId = $foto->produk_id;

        $this->deleteStoredFile($foto->foto);
        $foto->delete();

        return redirect()->route('backend.produk.show', $produkId)
            ->with('success', 'Foto berhasil dihapus.');
    }

    /* ========================= Helper =========================== */

    private function processImage($file)
    {
        $name = date('YmdHis') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $dir = 'storage/img-produk/';

        ImageHelper::uploadAndResize($file, $dir, $name);
        ImageHelper::uploadAndResize($file, $dir, 'thumb_lg_' . $name, 800, null);
        ImageHelper::uploadAndResize($file, $dir, 'thumb_md_' . $name, 500, 519);
        ImageHelper::uploadAndResize($file, $dir, 'thumb_sm_' . $name, 100, 110);

        return $name;
    }

    private function deleteOldImages($filename)
    {
        if (!$filename)
            return;

        $this->deleteStoredFile($filename);
        $this->deleteStoredFile('thumb_lg_' . $filename);
        $this->deleteStoredFile('thumb_md_' . $filename);
        $this->deleteStoredFile('thumb_sm_' . $filename);
    }

    private function deleteStoredFile($filename)
    {
        $path = public_path('storage/img-produk/' . $filename);

        if (file_exists($path)) {
            @unlink($path);
        }
    }

    private function processSinglePhoto($file)
    {
        $name = date('YmdHis') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $dir = 'storage/img-produk/';

        ImageHelper::uploadAndResize($file, $dir, $name, 800, null);

        return $name;
    }

    public function detail($id)
    {
        $fotoProdukTambahan = FotoProduk::where('produk_id', $id)->get();
        $detail = Produk::findOrFail($id);
        $kategori = Kategori::orderBy('nama_kategori', 'desc')->get();
        return view('v_produk.detail', [
            'judul' => 'Detail Produk',
            'kategori' => $kategori,
            'row' => $detail,
            'fotoProdukTambahan' => $fotoProdukTambahan
        ]);
    }
    public function produkKategori($id)
    {
        $kategori = Kategori::orderBy('nama_kategori', 'desc')->get();
        $produk = Produk::where('kategori_id', $id)->where('status', 1)->orderBy('updated_at', 'desc')->paginate(6);
        return view('v_produk.produkkategori', [
            'judul' => 'Filter Kategori',
            'kategori' => $kategori,
            'produk' => $produk,
        ]);
    }
    public function produkAll()
    {
        $kategori = Kategori::orderBy('nama_kategori', 'desc')->get();
        $produk = Produk::where('status', 1)->orderBy('updated_at', 'desc')->paginate(6);
        return view('v_produk.index', [
            'judul' => 'Semua Produk',
            'kategori' => $kategori,
            'produk' => $produk,
        ]);
    }
}