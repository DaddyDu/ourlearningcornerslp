<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import logo from '../../assets/icons/logo.png';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <img
        :src="logo"
        alt="Our Learning Corner logo"
        :class="className"
        v-bind="$attrs"
    />
</template>
