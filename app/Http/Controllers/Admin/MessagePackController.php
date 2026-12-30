<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessagePack;
use Illuminate\Http\Request;

/**
 * Extra WhatsApp message packs pharmacies can buy on top of their plan.
 */
class MessagePackController extends Controller
{
    public function index()
    {
        $packs = MessagePack::orderBy('messages')->get();

        return view('admin.message-packs.index', compact('packs'));
    }

    public function store(Request $request)
    {
        MessagePack::create($this->validated($request) + ['is_active' => true]);

        return redirect()->route('admin.message-packs.index')->with('success', __('custom.Message pack saved'));
    }

    public function update(Request $request, MessagePack $messagePack)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        $messagePack->update($data);

        return redirect()->route('admin.message-packs.index')->with('success', __('custom.Message pack saved'));
    }

    public function destroy(MessagePack $messagePack)
    {
        // Purchases already made keep their balance (the link is nulled), so deleting a pack is safe.
        $messagePack->delete();

        return redirect()->route('admin.message-packs.index')->with('success', __('custom.Message pack deleted'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'messages' => ['required', 'integer', 'min:1', 'max:1000000'],
            'price' => ['required', 'numeric', 'min:0'],
            'validity_months' => ['nullable', 'integer', 'min:1', 'max:120'],
        ], [
            'name.required' => __('custom.Please enter the pack name'),
            'messages.required' => __('custom.Please enter the number of messages'),
            'messages.integer' => __('custom.Please enter the number of messages'),
            'messages.min' => __('custom.Please enter the number of messages'),
            'price.required' => __('custom.Please Enter Plan Price'),
            'price.numeric' => __('custom.Please Enter Plan Price'),
        ]);
    }
}
