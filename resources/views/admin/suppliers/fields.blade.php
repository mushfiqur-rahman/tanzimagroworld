<x-input name="name" label="Name" :value="$supplier?->name" maxlength="80" required />
<x-input name="phone" label="Phone" :value="$supplier?->phone" maxlength="30" />
<x-input name="address" label="Address" :value="$supplier?->address" maxlength="200" />
<x-input name="note" label="Note" :value="$supplier?->note" maxlength="500" />
