<div>
    <flux:chart wire:model="data" class="aspect-3/1">
        <flux:chart.svg>
            <flux:chart.line field="price" class="text-pink-500 dark:text-pink-400" />

            <flux:chart.axis axis="x" field="created_at" tick-count="20">
                <flux:chart.axis.line />
                <flux:chart.axis.tick />
            </flux:chart.axis>

            <flux:chart.axis axis="y" tick-start="min" position="right" tick-prefix="$" :format="[
            'notation' => 'compact',
            'compactDisplay' => 'short',
            'maximumFractionDigits' => 1,
        ]"> >
                <flux:chart.axis.grid />
                <flux:chart.axis.tick />
            </flux:chart.axis>

            <flux:chart.cursor />
        </flux:chart.svg>

        <flux:chart.tooltip>
            <flux:chart.tooltip.heading field="created_at" :format="['hour' => '2-digit', 'minute' => '2-digit', 'hour12' => false]" />
            <flux:chart.tooltip.value field="price" label="Price" />
        </flux:chart.tooltip>
    </flux:chart>

    <flux:chart wire:model="full_data" class="aspect-3/1">
        <flux:chart.svg>
            <flux:chart.line field="price" class="text-pink-500 dark:text-pink-400" />

            <flux:chart.axis axis="x" field="created_at" tick-count="20">
                <flux:chart.axis.line />
                <flux:chart.axis.tick />
            </flux:chart.axis>

            <flux:chart.axis axis="y" tick-start="min" position="right" tick-prefix="$" :format="[
            'notation' => 'compact',
            'compactDisplay' => 'short',
            'maximumFractionDigits' => 1,
        ]"> >
                <flux:chart.axis.grid />
                <flux:chart.axis.tick />
            </flux:chart.axis>

            <flux:chart.cursor />
        </flux:chart.svg>

        <flux:chart.tooltip>
            <flux:chart.tooltip.heading field="created_at" :format="['hour' => '2-digit', 'minute' => '2-digit', 'hour12' => false]" />
            <flux:chart.tooltip.value field="price" label="Price" />
        </flux:chart.tooltip>
    </flux:chart>
</div>
