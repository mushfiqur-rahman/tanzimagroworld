<div class="grid grid-cols-[1fr_1fr_auto] items-center gap-2 border-b border-line pb-3 sm:grid-cols-[1fr_8.5rem_9rem_7rem_auto]" data-row>
    <select name="items[{{ $i }}][variant_id]" class="control col-span-3 sm:col-span-1" aria-label="Product and size" required><option value="">Choose a product</option>@foreach ($sizes as $id => $text)<option value="{{ $id }}" @selected((string) ($row['variant_id'] ?? '') === (string) $id)>{{ $text }}</option>@endforeach</select>
    <input name="items[{{ $i }}][qty]" type="number" min="1" max="100000" value="{{ $row['qty'] ?? '' }}" class="control" placeholder="How many" aria-label="How many" data-qty required>
    <input name="items[{{ $i }}][total]" type="number" min="0" max="10000000" value="{{ $row['total'] ?? '' }}" class="control" placeholder="Price for all" aria-label="Price for all, in taka" data-line required>
    <output class="col-span-2 text-sm text-muted sm:col-span-1" data-each></output>
    <button type="button" class="size-11 shrink-0 text-danger" data-remove-row aria-label="Remove this line"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
</div>
