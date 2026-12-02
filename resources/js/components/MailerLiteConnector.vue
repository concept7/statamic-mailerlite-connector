<script setup>
import { ConnectionList, ConnectionSummary } from '@statamic/cms';
import { Alert, Badge, Heading } from '@statamic/cms/ui';

const props = defineProps({
    form: Object,
    modelValue: { type: Array, default: () => [] },
    errors: { type: Object, default: () => ({}) },
    blueprint: Object,
    meta: { type: Object, default: () => ({}) },
    defaults: Object,
    groupNames: { type: Object, default: () => ({}) },
    notConfigured: Boolean,
    settingsUrl: String,
    labels: { type: Object, required: true },
});

defineEmits(['update:modelValue']);

function groupSummary(connection) {
    const groups = Array.isArray(connection.groups) ? connection.groups : [];

    if (groups.length === 0) {
        return props.labels.noGroups;
    }

    return groups.map((id) => props.groupNames[id] ?? id).join(', ');
}
</script>

<template>
    <Heading :text="labels.heading" class="mb-2" />

    <Alert v-if="notConfigured" variant="warning" class="mb-4">
        {{ labels.notConfigured }}
        <a v-if="settingsUrl" :href="settingsUrl" class="underline">{{ labels.openSettings }}</a>
    </Alert>

    <ConnectionList
        :model-value="modelValue"
        :errors="errors"
        :defaults="defaults"
        :blueprint="blueprint"
        :meta="meta"
        name="mailerlite-connection"
        :add-label="labels.add"
        :description="labels.description"
        :delete-heading="labels.deleteHeading"
        :delete-description="labels.deleteDescription"
        :always-label="labels.always"
        :if-label="labels.if"
        @update:model-value="$emit('update:modelValue', $event)"
    >
        <template #header="{ item, collapsed }">
            <Badge size="lg" pill color="white" class="gap-1 px-3 text-gray-950">
                <span class="st-text-trim-optical-cap">{{ groupSummary(item) }}</span>
            </Badge>
            <ConnectionSummary v-show="collapsed" :conditions="item.conditions" />
        </template>
    </ConnectionList>
</template>
