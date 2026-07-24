<script setup>
import { computed, watch } from 'vue'

const props = defineProps({
    provinces: Array,
    districts: Array,
    municipals: Array,
    form: Object,

    provinceField: { type: String, default: 'province_id' },
    districtField: { type: String, default: 'district_id' },
    municipalField: { type: String, default: 'municipal_id' },
})

const filteredDistricts = computed(() =>
    props.districts.filter(
        d => d.province_id == props.form[props.provinceField]
    )
)

const filteredMunicipals = computed(() =>
    props.municipals.filter(
        m => m.district_id == props.form[props.districtField]
    )
)

watch(
    () => props.form[props.provinceField],
    () => {
        props.form[props.districtField] = ''
        props.form[props.municipalField] = ''
    }
)

watch(
    () => props.form[props.districtField],
    () => {
        props.form[props.municipalField] = ''
    }
)
</script>

<template>
<div class="grid grid-cols-3 gap-4 col-span-2">

    <select v-model="form[provinceField]" class="border p-2 rounded-md">
        <option value="">Province</option>
        <option v-for="p in provinces" :key="p.id" :value="p.id">
            {{ p.province_name }}
        </option>
    </select>

    <select v-model="form[districtField]" class="border p-2 rounded-md">
        <option value="">District</option>
        <option v-for="d in filteredDistricts" :key="d.id" :value="d.id">
            {{ d.district_name }}
        </option>
    </select>

    <select v-model="form[municipalField]" class="border p-2 rounded-md">
        <option value="">Municipality</option>
        <option v-for="m in filteredMunicipals" :key="m.id" :value="m.id">
            {{ m.municipal_name }}
        </option>
    </select>

</div>
</template>
