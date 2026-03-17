<script setup>
import { Head, Link, router, usePage, useForm } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import Modal from "@/Components/Modal.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import InputError from "@/Components/InputError.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";
import { ref, computed, onMounted, onUnmounted, watch } from "vue";
import {
    Listbox,
    ListboxButton,
    ListboxOptions,
    ListboxOption,
} from "@headlessui/vue";

import Swiper from "swiper";
import { Navigation, Pagination, Keyboard, Grid } from "swiper/modules";
import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/pagination";
import "swiper/css/grid";

const page = usePage();
const permissions = computed(() => page.props?.auth?.permissions ?? {});
const props = defineProps({
    tasks: Array,
    filters: Object,
});

const isStaff = computed(
    () =>
        permissions.value.can_projects_read &&
        !permissions.value.can_manage_projects &&
        !permissions.value.can_manage_users,
);

const isAssignedToTask = (task) => {
    return task.assigned_users?.some((u) => u.id === page.props.auth.user.id);
};

const isTimerCreator = (task) => {
    const myId = String(page.props.auth?.user?.id || "").toLowerCase();
    const leaderId = String(task.timer_leader_id || "").toLowerCase();

    // 1. Cek leader_id dari data task (prioritas utama, paling akurat)
    if (myId !== "" && leaderId !== "" && myId === leaderId) return true;

    // 2. Fallback ke boolean flag (di-set saat optimistic update di joinTask)
    if (task.is_timer_leader === true) return true;

    return false;
};

const amIJoined = (task) => {
    const userId = page.props.auth?.user?.id;
    if (!userId) return false;

    // 1. Cek apakah saya leader aktif (timer_leader_id === myId)
    const isLeader = isTimerCreator(task);
    if (isLeader) return true;

    // 2. Cek user_started_at langsung (di-set saat joinTask optimistic update)
    if (task.user_started_at) return true;

    // 3. Cek pivot assigned_users (data dari server)
    const me = task.assigned_users?.find(
        (u) => String(u.id).toLowerCase() === String(userId).toLowerCase()
    );
    if (me && me.pivot?.started_at) return true;

    // 4. Cek leaderRecord — jika punya accumulated seconds,
    //    berarti pernah jadi leader dan masih perlu akses Done & Add Time
    const lr = leaderRecord.value[task.id];
    if (lr && (lr.accumulatedSeconds > 0 || lr.sessionStart)) return true;

    return false;
};

const joinedCount = (task) => {
    return task.assigned_users?.filter((u) => u.pivot?.started_at).length || 0;
};

const searchQuery = ref(props.filters?.search || "");
const statusFilter = ref(props.filters?.status || "");
const priorityFilter = ref(props.filters?.priority || "");
const isPageReload = ref(false);
const openDropdownId = ref(null);
const toogleOpen = (taskId) => {
    openDropdownId.value = openDropdownId.value === taskId ? null : taskId;
};

const MAX_HOURS = 12;
const timerMap = ref({});
const addHourInput = ref({});
const showAddPanel = ref({});
const activeTaskId = ref(null);
// ============================================================
// PERSISTENT RECORDS — disimpan di sessionStorage agar
// tidak hilang saat page refresh (reset saat tab ditutup)
// ============================================================

const STORAGE_KEY_EXIT   = 'task_exit_record';
const STORAGE_KEY_LEADER = 'task_leader_record';

const loadFromStorage = (key) => {
    try {
        const raw = sessionStorage.getItem(key);
        if (!raw) return {};
        const parsed = JSON.parse(raw);
        // Konversi string ISO kembali ke Date object
        Object.keys(parsed).forEach((taskId) => {
            const r = parsed[taskId];
            if (r.joinedAt)      r.joinedAt      = new Date(r.joinedAt);
            if (r.exitedAt)      r.exitedAt      = new Date(r.exitedAt);
            if (r.sessionStart)  r.sessionStart  = new Date(r.sessionStart);
        });
        return parsed;
    } catch {
        return {};
    }
};

const saveToStorage = (key, data) => {
    try {
        sessionStorage.setItem(key, JSON.stringify(data));
    } catch {
        // sessionStorage penuh atau tidak tersedia — abaikan
    }
};

// Menyimpan catatan waktu join & exit untuk non-leader
// Format: { [taskId]: { joinedAt: Date, exitedAt: Date, totalSeconds: number } }
const exitRecord = ref(loadFromStorage(STORAGE_KEY_EXIT));

// Menyimpan akumulasi durasi kerja leader (sesi-sesi sebelum pause)
// Format: { [taskId]: { sessionStart: Date, accumulatedSeconds: number } }
const leaderRecord = ref(loadFromStorage(STORAGE_KEY_LEADER));

// Watch perubahan dan simpan otomatis ke sessionStorage
watch(exitRecord, (val) => saveToStorage(STORAGE_KEY_EXIT, val), { deep: true });
watch(leaderRecord, (val) => saveToStorage(STORAGE_KEY_LEADER, val), { deep: true });

// Hitung total detik yang sudah dikerja hari ini untuk task tertentu
// (akumulasi semua sesi exit dalam hari yang sama)
const todayWorkedSeconds = (taskId) => {
    const record = exitRecord.value[taskId];
    if (!record) return 0;
    return record.totalSeconds || 0;
};

// ============================================================
// FIX: isMaximized sekarang juga cek apakah remaining sudah
// mencapai batas maksimal (43200 detik / 12 jam).
// Ini mencegah tombol Add Time muncul saat task baru dibuat
// dengan estimasi 12 jam (total_duration_hours masih 0,
// tapi remaining sudah di angka maksimal).
// ============================================================
const isMaximized = (task) => {
    // Cek 1: total jam yang sudah dikerjakan >= estimasi
    if ((task.total_duration_hours || 0) >= (task.estimated_hours || 0)) return true;

    // Cek 2: remaining timer sudah di angka maksimal (12 jam / 43200 detik)
    const timerState = timerMap.value[task.id];
    const remaining = timerState
        ? timerState.remaining
        : Math.round((task.remaining_seconds ?? (task.estimated_hours || 0) * 3600));
    return remaining >= MAX_HOURS * 3600; // >= 43200 detik
};

// Cek apakah staff 2 masih boleh join kembali:
// - Timer belum expired (remaining > 0)
// - Total kerja hari ini < 12 jam (43200 detik)
const canRejoin = (task) => {
    const timer = getTimer(task.id);
    if (timer.expired || timer.remaining <= 0) return false;
    if (isMaximized(task)) return false;
    const workedToday = todayWorkedSeconds(task.id);
    return workedToday < (MAX_HOURS * 3600); // < 43200 detik
};

const initTimer = (task) => {
    if (timerMap.value[task.id]) return;

    const initialSeconds =
        task.remaining_seconds !== null
            ? Math.round(Number(task.remaining_seconds))
            : Math.round((task.estimated_hours || 0) * 3600);

    timerMap.value[task.id] = {
        remaining: Math.max(0, initialSeconds),
        total: Math.max(0, Math.round((task.estimated_hours || 0) * 3600)),
        running: false,
        expired: initialSeconds <= 0,
        intervalId: null,
    };
    addHourInput.value[task.id] = 1;
    showAddPanel.value[task.id] = false;

    if (task.is_timer_running && initialSeconds > 0) {
        const userId = page.props.auth?.user?.id;
        const myAssignment = task.assigned_users?.find(
            (u) => String(u.id).toLowerCase() === String(userId).toLowerCase()
        );
        const iJoined = task.user_started_at
            || (myAssignment && myAssignment.pivot?.started_at)
            || (task.timer_leader_id && String(task.timer_leader_id).toLowerCase() === String(userId).toLowerCase());

        if (iJoined) {
            activeTaskId.value = task.id;

            // Restore leaderRecord setelah page refresh
            const isLeader = task.timer_leader_id &&
                String(task.timer_leader_id).toLowerCase() === String(userId).toLowerCase();

            if (isLeader) {
                const existing = leaderRecord.value[task.id];
                if (!existing?.sessionStart) {
                    // Tidak ada sessionStart — buat baru dari sekarang
                    // accumulatedSeconds tetap dari storage (jika ada)
                    leaderRecord.value[task.id] = {
                        sessionStart: new Date(),
                        accumulatedSeconds: existing?.accumulatedSeconds || 0,
                    };
                }
                // Jika sudah ada sessionStart dari storage — gunakan apa adanya
            }
        }
        // Tetap jalankan timer visual untuk semua user (tampilan countdown)
        startTimer(task.id, false);
    }
};

const syncTimerToBackend = (taskId, newStatus = null) => {
    const timerState = timerMap.value[taskId];
    if (!timerState) return;

    const task = props.tasks.find((t) => t.id === taskId);
    let finalStatus = newStatus || (task ? task.status : null);

    if (timerState.running && (finalStatus === "to_do" || !finalStatus)) {
        finalStatus = "in_progress";
    }

    if (newStatus && task) {
        task.status = newStatus;
    }

    const currentRole = page.props.auth.user.role || page.url.split("/")[1];

    axios
        .patch(
            route("tasks.updateTime", {
                role: currentRole,
                tasks: taskId,
            }),
            {
                remaining_seconds: timerState.remaining,
                status: finalStatus,
                is_running: timerState.running,
            },
        )
        .then(() => {
            console.log("Timer & Status synced via Axios");
        })
        .catch((error) => {
            console.error("Timer sync failed:", error);
            pauseTimer(taskId, false);
        });
};

const startTimer = (taskId, updateDb = true) => {
    const timerState = timerMap.value[taskId];
    if (!timerState || timerState.expired) return;

    if (updateDb) {
        const task = props.tasks.find((t) => t.id === taskId);
        const unfinishedDependencies = task.dependencies?.filter(
            (d) => d.status !== "done",
        );

        if (unfinishedDependencies && unfinishedDependencies.length > 0) {
            const depNames = unfinishedDependencies
                .map((d) => d.task_name)
                .join(", ");
            alert(
                `Cannot start: This task depends on unfinished tasks: ${depNames}`,
            );
            return;
        }
    }

    timerState.running = true;

    if (updateDb) {
        activeTaskId.value = taskId;
        syncTimerToBackend(taskId, "in_progress");
    }

    if (timerState.intervalId) clearInterval(timerState.intervalId);

    timerState.intervalId = setInterval(() => {
        if (timerMap.value[taskId].remaining > 0) {
            timerMap.value[taskId].remaining--;

            if (updateDb && timerMap.value[taskId].remaining % 10 === 0) {
                syncTimerToBackend(taskId);
            }
        } else {
            timerState.running = false;
            timerState.expired = true;
            clearInterval(timerState.intervalId);
            timerState.intervalId = null;
            if (updateDb) {
                activeTaskId.value = null;
                syncTimerToBackend(taskId, "done");
            }
        }
    }, 1000);
};

const pauseTimer = (taskId, updateDb = true) => {
    const timerState = timerMap.value[taskId];
    if (!timerState || !timerState.running) return;

    timerState.running = false;
    clearInterval(timerState.intervalId);
    timerState.intervalId = null;

    if (updateDb) {
        activeTaskId.value = null;
        syncTimerToBackend(taskId);
    }
};

const getTimer = (taskId) =>
    timerMap.value[taskId] || {
        remaining: 0,
        total: 0,
        running: false,
        expired: false,
    };

const fmtTime = (totalSeconds) => {
    if (totalSeconds <= 0) return "00:00:00";

    const roundedSeconds = Math.floor(totalSeconds);

    const hours = String(Math.floor(roundedSeconds / 3600)).padStart(2, "0");
    const minutes = String(Math.floor((roundedSeconds % 3600) / 60)).padStart(
        2,
        "0",
    );
    const seconds = String(roundedSeconds % 60).padStart(2, "0");
    return `${hours}:${minutes}:${seconds}`;
};

const isTaskDisabled = (taskId) =>
    activeTaskId.value !== null && activeTaskId.value !== taskId;

const timerStatusLabel = (taskId) => {
    const timerState = getTimer(taskId);
    if (timerState.expired) return "Time's Up";
    if (timerState.running) return "Running";
    if (timerState.remaining < timerState.total) return "Paused";
    return "Ready";
};

const logModalOpen = ref(false);
const durationInputs = ref({
    h: 0,
    m: 0,
    s: 0,
});

const logForm = useForm({
    task_id: "",
    activity_date: new Date().toISOString().substr(0, 10),
    description: "",
    duration_hours: 0,
    mark_as_done: false,
});

watch(
    durationInputs,
    (newVal) => {
        let totalSeconds = newVal.h * 3600 + newVal.m * 60 + newVal.s;
        if (totalSeconds > 43200) {
            totalSeconds = 43200;
            durationInputs.value.h = 12;
            durationInputs.value.m = 0;
            durationInputs.value.s = 0;
        }
        logForm.duration_hours = parseFloat((totalSeconds / 3600).toFixed(4));
    },
    { deep: true, flush: "sync", immediate: true },
);

// Helper untuk cek apakah user yang buka modal adalah leader
// (berdasarkan task_id yang sedang dibuka di modal)
const isModalLeader = computed(() => {
    if (!logForm.task_id) return false;
    const task = props.tasks.find((t) => String(t.id) === String(logForm.task_id));
    if (!task) return false;
    if (isTimerCreator(task)) return true;
    const lr = leaderRecord.value[task.id];
    return lr && (lr.accumulatedSeconds > 0 || lr.sessionStart);
});

const submitLog = () => {
    const role = page.props.auth.user.role || page.url.split("/")[1];
    logForm.post(
        route("tasks.completeTask", {
            role,
            tasks: logForm.task_id,
        }),
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                // Bersihkan exitRecord & leaderRecord setelah log berhasil disubmit
                if (exitRecord.value[logForm.task_id]) {
                    delete exitRecord.value[logForm.task_id];
                }
                if (leaderRecord.value[logForm.task_id]) {
                    delete leaderRecord.value[logForm.task_id];
                }
                logModalOpen.value = false;
            },
        },
    );
};

const openLogModal = (task) => {
    const timerState = getTimer(task.id);

    // Cek apakah user ini punya leaderRecord (pernah/sedang jadi leader)
    // Gunakan ini sebagai penanda, bukan isTimerCreator() yang bisa null saat pause
    const lr = leaderRecord.value[task.id];
    const hasLeaderRecord = lr && (lr.accumulatedSeconds > 0 || lr.sessionStart);
    const isLeader = isTimerCreator(task) || hasLeaderRecord;

    let elapsedSeconds = 0;

    if (isLeader) {
        // LEADER: gunakan akumulasi dari leaderRecord
        const record = leaderRecord.value[task.id];

        if (record) {
            // Ambil akumulasi sesi sebelumnya
            let accumulated = record.accumulatedSeconds || 0;

            // Jika sesi sedang berjalan (belum di-pause), tambahkan waktu sesi sekarang
            if (record.sessionStart && task.is_timer_running) {
                const currentSessionSeconds = Math.max(
                    0,
                    Math.round((new Date().getTime() - record.sessionStart.getTime()) / 1000)
                );
                accumulated += currentSessionSeconds;
            }

            elapsedSeconds = accumulated;
        } else {
            // Fallback: tidak ada record (misal page refresh saat timer running)
            // Hitung dari selisih estimated - remaining
            const dbRemaining = Number(
                task.remaining_seconds || task.estimated_hours * 3600,
            );
            elapsedSeconds = Math.max(
                0,
                Math.round(dbRemaining - timerState.remaining),
            );
        }
    } else {
        // NON-LEADER: gunakan totalSeconds akumulasi semua sesi hari ini
        const record = exitRecord.value[task.id];
        if (record?.totalSeconds) {
            elapsedSeconds = record.totalSeconds;
        } else if (record?.joinedAt && record?.exitedAt) {
            // Fallback: hitung dari sesi terakhir saja
            elapsedSeconds = Math.max(
                0,
                Math.round((record.exitedAt.getTime() - record.joinedAt.getTime()) / 1000),
            );
        }
    }

    durationInputs.value.h = Math.floor(elapsedSeconds / 3600);
    durationInputs.value.m = Math.floor((elapsedSeconds % 3600) / 60);
    durationInputs.value.s = elapsedSeconds % 60;

    const totalSecs =
        durationInputs.value.h * 3600 +
        durationInputs.value.m * 60 +
        durationInputs.value.s;
    logForm.duration_hours = parseFloat((totalSecs / 3600).toFixed(4));

    logForm.task_id = task.id;
    logForm.description = "";
    logForm.activity_date = new Date().toISOString().split("T")[0];
    logForm.mark_as_done = isLeader; // isLeader sudah include leaderRecord check
    logModalOpen.value = true;
};

const joinTask = (taskId) => {
    const task = props.tasks.find((t) => t.id === taskId);
    const myId = page.props.auth?.user?.id;

    // OPTIMISTIC UPDATE: Langsung ubah UI agar terasa instan
    if (task && myId) {
        const now = new Date().toISOString();

        // SNAPSHOT: Cek apakah timer sedang berjalan SEBELUM kita ubah apapun
        // Ini mencegah race condition akibat reaktivitas Vue
        const wasAlreadyRunning = task.is_timer_running === true;

        if (!wasAlreadyRunning) {
            // Saya adalah yang PERTAMA memulai → saya jadi Leader
            // Paksa string agar konsisten dengan perbandingan di isTimerCreator()
            task.timer_leader_id = String(myId);
            task.is_timer_leader = true;
            task.timer_started_at = now;

            // Catat waktu mulai sesi ini untuk akumulasi durasi
            const prevLeaderRecord = leaderRecord.value[taskId];
            leaderRecord.value[taskId] = {
                sessionStart: new Date(),
                accumulatedSeconds: prevLeaderRecord?.accumulatedSeconds || 0,
            };
        } else {
            // Timer sudah jalan (staff lain memulai) → saya hanya Joiner
            task.is_timer_leader = false;
        }

        // Selalu catat waktu join yang akurat untuk semua non-leader
        // (termasuk saat task sudah running dari page load)
        if (!task.is_timer_leader && String(task.timer_leader_id || '') !== String(myId)) {
            const prevRecord = exitRecord.value[taskId];
            exitRecord.value[taskId] = {
                joinedAt: new Date(),   // waktu join yang akurat = sekarang
                exitedAt: null,
                totalSeconds: prevRecord?.totalSeconds || 0,
            };
        }

        // Set flag running dan user_started_at SETELAH penentuan leader
        task.is_timer_running = true;
        task.user_started_at = now;

        // SYNC PIVOT DATA OPTIMISTICALLY
        const me = page.props.auth.user;
        if (me) {
            if (!task.assigned_users) task.assigned_users = [];
            let myEntry = task.assigned_users.find(
                (u) => String(u.id).toLowerCase() === String(me.id).toLowerCase()
            );
            if (!myEntry) {
                myEntry = { ...me, pivot: { started_at: now } };
                task.assigned_users.push(myEntry);
            } else {
                if (!myEntry.pivot) myEntry.pivot = {};
                myEntry.pivot.started_at = now;
            }
        }

        activeTaskId.value = taskId;
        startTimer(taskId, false);
    }

    const role = page.props.auth.user.role || page.url.split("/")[1];
    router.post(
        route("tasks.joinTask", { role, tasks: taskId }),
        {},
        {
            preserveScroll: true,
            preserveState: true,  // KRITIS: jangan reset props optimistic
            onSuccess: (page) => {
                // Setelah server confirm, sinkronkan data dari server
                // tapi pertahankan timer_leader_id yang sudah kita set
                const updatedTask = props.tasks.find((t) => t.id === taskId);
                if (updatedTask) {
                    // Pastikan leader tetap saya setelah response server
                    const myId = page.props.auth?.user?.id;
                    if (myId && !updatedTask.timer_leader_id) {
                        updatedTask.timer_leader_id = String(myId);
                        updatedTask.is_timer_leader = true;
                    }
                }
            },
        },
    );
};

const leaveTask = (taskId) => {
    const task = props.tasks.find((t) => t.id === taskId);
    // OPTIMISTIC UPDATE: Langsung ubah UI agar terasa instan
    if (task) {
        const isLeader = isTimerCreator(task);

        // Untuk non-leader: simpan waktu exit agar bisa hitung durasi di modal Done
        if (!isLeader) {
            const exitedAt = new Date();
            const record = exitRecord.value[taskId];

            if (record?.joinedAt) {
                // Hitung durasi sesi ini
                const sessionSeconds = Math.max(
                    0,
                    Math.round((exitedAt.getTime() - record.joinedAt.getTime()) / 1000)
                );
                // Akumulasi total detik hari ini
                exitRecord.value[taskId] = {
                    ...record,
                    exitedAt,
                    totalSeconds: (record.totalSeconds || 0) + sessionSeconds,
                };
            } else {
                // Fallback: tidak ada record join (misal page refresh atau join saat page load)
                // Tidak bisa hitung durasi dengan akurat, set 0 agar user isi manual
                exitRecord.value[taskId] = {
                    joinedAt: exitedAt,
                    exitedAt,
                    totalSeconds: 0,
                };
            }
        }

        activeTaskId.value = null;

        if (isLeader) {
            // LEADER PAUSE:
            // - Timer global berhenti
            // - Reset timer_leader_id → siapapun bisa jadi leader berikutnya
            // - user_started_at & is_timer_leader DI-RESET agar posisi "bebas"
            task.is_timer_running = false;
            task.timer_leader_id = null;
            task.is_timer_leader = false;
            task.user_started_at = null;
            pauseTimer(taskId, false);

            // Akumulasi durasi sesi ini ke leaderRecord sebelum reset
            const record = leaderRecord.value[taskId];
            if (record?.sessionStart) {
                const sessionSeconds = Math.max(
                    0,
                    Math.round((new Date().getTime() - record.sessionStart.getTime()) / 1000)
                );
                leaderRecord.value[taskId] = {
                    sessionStart: null,
                    accumulatedSeconds: (record.accumulatedSeconds || 0) + sessionSeconds,
                };
            }

            // Reset pivot started_at
            const me = page.props.auth.user;
            if (me && task.assigned_users) {
                const myEntry = task.assigned_users.find((u) => u.id === me.id);
                if (myEntry && myEntry.pivot) {
                    myEntry.pivot.started_at = null;
                }
            }
        } else {
            // NON-LEADER EXIT:
            // - Reset semua status join
            // - Timer global tetap jalan (leader lain masih kerja)
            task.user_started_at = null;
            task.is_timer_leader = false;
            task.timer_leader_id = null;

            const me = page.props.auth.user;
            if (me && task.assigned_users) {
                const myEntry = task.assigned_users.find((u) => u.id === me.id);
                if (myEntry && myEntry.pivot) {
                    myEntry.pivot.started_at = null;
                }
            }

            // KRITIS: Jika punya leaderRecord (ex-leader yang exit),
            // pindahkan akumulasi ke exitRecord agar duration tetap tersimpan
            // dan amIJoined() kembali false (tidak stuck di Kondisi 1)
            const lr = leaderRecord.value[taskId];
            if (lr) {
                const exitedAt = new Date();
                // Hitung sisa sesi yang belum diakumulasi (jika ada sessionStart aktif)
                let bonus = 0;
                if (lr.sessionStart) {
                    bonus = Math.max(
                        0,
                        Math.round((exitedAt.getTime() - lr.sessionStart.getTime()) / 1000)
                    );
                }
                const totalSeconds = (lr.accumulatedSeconds || 0) + bonus;

                // Merge ke exitRecord (pertahankan exitRecord yang ada jika non-leader juga punya)
                const prevExit = exitRecord.value[taskId];
                exitRecord.value[taskId] = {
                    joinedAt: exitedAt,
                    exitedAt,
                    totalSeconds: (prevExit?.totalSeconds || 0) + totalSeconds,
                };

                // Hapus leaderRecord agar amIJoined() tidak stuck true
                delete leaderRecord.value[taskId];
            }

            // Timer visual tetap jalan (leader baru masih kerja)
        }
    }

    const role = page.props.auth.user.role || page.url.split("/")[1];
    router.post(
        route("tasks.leaveTask", { role, tasks: taskId }),
        {},
        {
            preserveScroll: true,
            preserveState: true,  // KRITIS: jangan reset props optimistic
        },
    );
};


const validateAddHourInput = (taskId) => {
    let value = addHourInput.value[taskId];
    if (value > MAX_HOURS) {
        addHourInput.value[taskId] = MAX_HOURS;
    } else if (value < 1 && value !== "") {
        addHourInput.value[taskId] = 1;
    }
};

const addTime = (taskId) => {
    const timerState = timerMap.value[taskId];
    if (!timerState) return;
    const hoursToAdd = Math.max(1, Number(addHourInput.value[taskId]) || 1);
    const secondsToAdd = hoursToAdd * 3600;

    timerState.remaining = Math.min(
        timerState.remaining + secondsToAdd,
        MAX_HOURS * 3600,
    );

    const task = props.tasks.find((t) => t.id === taskId);
    if (task) {
        task.remaining_seconds = Number(task.remaining_seconds) + secondsToAdd;
    }

    timerState.expired = false;
    showAddPanel.value[taskId] = false;

    syncTimerToBackend(taskId);
};

const handleBeforeUnload = () => {
    if (activeTaskId.value) {
        const taskId = activeTaskId.value;
        const timerState = timerMap.value[taskId];
        if (timerState) {
            const currentRole =
                page.props.auth.user.role || page.url.split("/")[1];
            const url = route("tasks.updateTime", {
                role: currentRole,
                tasks: taskId,
            });

            const formData = new FormData();
            formData.append("remaining_seconds", timerState.remaining);
            formData.append("status", "in_progress");
            formData.append("is_running", "false");
            formData.append("_method", "PATCH");
            formData.append(
                "_token",
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute("content") || "",
            );

            navigator.sendBeacon(url, formData);
        }
    }
};

onUnmounted(() => {
    window.removeEventListener("beforeunload", handleBeforeUnload);
    Object.values(timerMap.value).forEach((timerState) => {
        if (timerState.intervalId) clearInterval(timerState.intervalId);
    });
});

const statusOptions = [
    { value: "to_do", label: "To Do", color: "bg-slate-100 text-slate-700" },
    {
        value: "in_progress",
        label: "In Progress",
        color: "bg-sky-100 text-sky-700",
    },
    {
        value: "in_review",
        label: "In Review",
        color: "bg-rose-100 text-rose-700",
    },
    { value: "done", label: "Done", color: "bg-emerald-100 text-emerald-700" },
];

const priorityOptions = [
    { value: "low", label: "Low", color: "bg-emerald-100 text-emerald-700" },
    { value: "medium", label: "Medium", color: "bg-sky-100 text-sky-700" },
    { value: "high", label: "High", color: "bg-orange-100 text-orange-700" },
    { value: "urgent", label: "Urgent", color: "bg-rose-100 text-rose-700" },
];

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("us-US", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
};

const humanDuration = computed(() => {
    const { h, m, s } = durationInputs.value;
    const parts = [];
    if (h > 0) parts.push(`${h} hr`);
    if (m > 0) parts.push(`${m} min`);
    if (s > 0 && h === 0) parts.push(`${s} sec`);
    return parts.length > 0 ? parts.join(" ") : "0 sec";
});

const fmtFullDate = (dateString) => {
    if (!dateString) return "-";
    const date = new Date(dateString);
    const today = new Date().toISOString().split("T")[0];
    const yesterday = new Date(Date.now() - 86400000)
        .toISOString()
        .split("T")[0];

    const options = {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
    };

    const formattedDate = date.toLocaleDateString("us-US", options);

    if (dateString === today) return `Today, ${formattedDate}`;
    if (dateString === yesterday) return `Yesterday, ${formattedDate}`;

    return formattedDate;
};

const getStatusColor = (status) => {
    const map = {
        pending: "bg-amber-100 text-amber-700",
        in_progress: "bg-sky-100 text-sky-700",
        done: "bg-emerald-100 text-emerald-700",
        in_review: "bg-rose-100 text-rose-700",
        to_do: "bg-slate-100 text-slate-700",
    };
    return map[status] || "bg-slate-100 text-slate-700";
};

const getPriorityColor = (priority) => {
    const map = {
        low: "bg-emerald-100 text-emerald-700",
        medium: "bg-sky-100 text-sky-700",
        high: "bg-orange-100 text-orange-700",
        urgent: "bg-rose-100 text-rose-700",
    };
    return map[priority] || "bg-slate-100 text-slate-700";
};

const getCardBorderColor = (status) => {
    const map = {
        pending: "border-t-4 border-t-amber-500",
        in_progress: "border-t-4 border-t-sky-500",
        done: "border-t-4 border-t-emerald-500",
        in_review: "border-t-4 border-t-rose-500",
        to_do: "border-t-4 border-t-slate-400",
    };
    return map[status] || "border-t-4 border-t-slate-300";
};

const getInitial = (name) => (name ? name.charAt(0).toUpperCase() : "?");

const getAvatarColor = (name) => {
    if (!name) return "bg-slate-200 text-slate-700";
    const colors = [
        "bg-rose-200 text-rose-700",
        "bg-sky-200 text-sky-700",
        "bg-emerald-200 text-emerald-700",
        "bg-amber-200 text-amber-700",
        "bg-purple-200 text-purple-700",
        "bg-pink-200 text-pink-700",
        "bg-indigo-200 text-indigo-700",
        "bg-orange-200 text-orange-700",
    ];
    return colors[name.charCodeAt(0) % colors.length];
};

const selectedStatusLabel = computed(
    () =>
        statusOptions.find((s) => s.value === statusFilter.value)?.label ||
        "All Status",
);

const applyFilters = () => {
    router.get(
        route("tasks.index", {
            role: permissions.value.can_manage_users
                ? "admin"
                : permissions.value.can_manage_activity_log &&
                    !permissions.value.can_manage_activity_log
                  ? "manager"
                  : permissions.value.can_projects_read &&
                      !permissions.value.can_manage_activity_report
                    ? "staff"
                    : "auditor",
        }),
        {
            search: searchQuery.value || undefined,
            status: statusFilter.value || undefined,
            priority: priorityFilter.value || undefined,
        },
        { preserveState: false, preserveScroll: true, replace: true },
    );
};

let debounceTimer = null;
watch(searchQuery, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => applyFilters(), 300);
});
watch([statusFilter, priorityFilter], () => applyFilters());

onMounted(() => {
    props.tasks.forEach((task) => initTimer(task));

    window.addEventListener("beforeunload", handleBeforeUnload);

    if (window.Echo) {
        window.Echo.private("tasks")
            .listen(".TimerUpdated", (e) => {
                const task = props.tasks.find((t) => t.id === e.taskId);
                const timerState = timerMap.value[e.taskId];
                const myId = page.props.auth.user.id;
                const isFromMe = String(e.updaterId) === String(myId);

                // ============================================================
                // DEBUG LOG — hapus setelah bug selesai
                // ============================================================
                window._timerEventCount = (window._timerEventCount || 0) + 1;
                console.group(`[TimerUpdated #${window._timerEventCount}] task=${e.taskId}`);
                console.log('isFromMe     :', isFromMe);
                console.log('myId         :', myId, typeof myId);
                console.log('e.updaterId  :', e.updaterId, typeof e.updaterId);
                console.log('e.leaderId   :', e.leaderId, typeof e.leaderId);
                console.log('e.isRunning  :', e.isTimerRunning);
                console.log('task.timer_leader_id (before):', task?.timer_leader_id);
                console.log('task.is_timer_leader (before):', task?.is_timer_leader);
                console.trace('call stack');
                console.groupEnd();
                // ============================================================

                if (task) {
                    task.status = e.status;
                    task.is_timer_running = e.isTimerRunning;
                    task.timer_started_at = e.timerStartedAt;

                    if (isFromMe) {
                        // Event dari SAYA sendiri:
                        // JANGAN overwrite timer_leader_id / is_timer_leader
                        //
                        // JUGA jangan overwrite user_started_at jika:
                        // - Saya leader (is_timer_leader = true)
                        // - Timer baru saja di-pause (is_timer_running = false)
                        // Karena setelah pause, leader harus tetap "joined"
                        // agar tombol Done & Add Time tetap tampil.
                        const iAmLeader = task.is_timer_leader === true
                            || String(task.timer_leader_id || '').toLowerCase() === String(myId).toLowerCase();

                        if (!iAmLeader || e.isTimerRunning) {
                            // Bukan leader, atau timer masih running → update normal
                            task.user_started_at = e.userStartedAt;
                        }
                        // Leader + timer baru pause → SKIP update user_started_at
                        // agar amIJoined() tetap true dan tombol Done/Add Time tetap muncul
                    } else {
                        // Event dari orang LAIN
                        // PROTEKSI: Jika saat ini saya sudah jadi leader dan timer masih
                        // running, jangan overwrite dengan data yang bisa merusak state.
                        // Ini terjadi saat staff lain leave — server mungkin kirim
                        // leaderId yang null/salah karena race condition di DB.
                        const iAmCurrentlyLeader =
                            String(task.timer_leader_id || "").toLowerCase() === String(myId).toLowerCase()
                            || task.is_timer_leader === true;

                        const incomingLeader = e.leaderId ? String(e.leaderId) : null;

                        if (iAmCurrentlyLeader && e.isTimerRunning && !incomingLeader) {
                            // Saya leader, timer masih jalan, tapi server kirim leaderId=null
                            // → Abaikan update leader, pertahankan state yang sudah benar
                            console.warn('[TimerUpdated] Ignoring null leaderId — I am still the leader');
                        } else {
                            // Normal: update leader dari server
                            task.timer_leader_id = incomingLeader;
                            task.is_timer_leader = incomingLeader
                                ? incomingLeader.toLowerCase() === String(myId).toLowerCase()
                                : false;
                        }

                        // Selalu update user_started_at untuk orang lain
                        // (untuk joined count & avatar indicator)
                        const updaterEntry = task.assigned_users?.find(
                            (u) => String(u.id) === String(e.updaterId),
                        );
                        if (updaterEntry) {
                            if (!updaterEntry.pivot) updaterEntry.pivot = {};
                            updaterEntry.pivot.started_at = e.userStartedAt;
                        }
                    }

                    // SINKRONISASI PIVOT DATA untuk semua user
                    const updater = task.assigned_users?.find(
                        (u) => String(u.id) === String(e.updaterId),
                    );
                    if (updater) {
                        if (!updater.pivot) updater.pivot = {};
                        updater.pivot.started_at = e.userStartedAt;
                    }
                }

                // DEBUG: log state SETELAH semua update
                if (task) {
                    console.log(`[TimerUpdated AFTER] isFromMe=${isFromMe} is_timer_leader=${task.is_timer_leader} timer_leader_id=${task.timer_leader_id} user_started_at=${task.user_started_at} isTimerCreator=${isTimerCreator(task)} amIJoined=${amIJoined(task)}`);
                }

                // Hanya jalankan sinkronisasi timer jika bukan SAYA yang memicu
                if (!isFromMe) {
                    if (timerState) {
                        timerState.remaining = e.remainingSeconds;

                        if (e.isTimerRunning) {
                            startTimer(e.taskId, false);
                            timerState.running = true;
                        } else {
                            pauseTimer(e.taskId, false);
                            timerState.running = false;
                        }
                    }
                }
            })
            .listen(".ActivityLogUpdated", (e) => {
                const task = props.tasks.find(
                    (t) => t.id === e.activityLog.task_id,
                );
                if (task) {
                    task.status = e.activityLog.task.status;

                    // RESET PERSISTENT RECORDS saat log ditolak (Task kembali In Progress)
                    if (task.status === "in_progress" || task.status === "to_do") {
                        if (exitRecord.value[task.id]) {
                            delete exitRecord.value[task.id];
                        }
                        if (leaderRecord.value[task.id]) {
                            delete leaderRecord.value[task.id];
                        }
                    }

                    if (task.status === "in_progress") {
                        const timerState = timerMap.value[task.id];
                        if (timerState) {
                            timerState.remaining = 0;
                            timerState.total = 0;
                            timerState.expired = true;
                            pauseTimer(task.id, false);
                        }
                    }
                }
            })
            .listen(".TaskCreated", (e) => {
                const newTask = e.task;
                const authUser = page.props.auth.user;

                if (!authUser) return;

                const isAdminOrManager =
                    permissions.value.can_manage_projects ||
                    permissions.value.can_manage_users ||
                    permissions.value.can_manage_activity_report;

                const isAssigned = newTask.assigned_users?.some(
                    (u) => u.id === authUser.id,
                );

                const creatorId = newTask.created_by?.id || newTask.created_by;
                const isCreator = creatorId === authUser.id;

                if (isAdminOrManager || isAssigned || isCreator) {
                    if (!props.tasks.some((t) => t.id == newTask.id)) {
                        props.tasks.push(newTask);
                        initTimer(newTask);

                        setTimeout(() => {
                            const swiperEl =
                                document.querySelector(".task-swiper")?.swiper;
                            if (swiperEl) swiperEl.update();
                        }, 100);
                    }
                }
            });
    }

    new Swiper(".task-swiper", {
        modules: [Navigation, Pagination, Keyboard, Grid],
        slidesPerView: 1,
        slidesPerGroup: 1,
        grid: { rows: 2, fill: "row" },
        spaceBetween: 20,
        keyboard: { enabled: true, onlyInViewport: false },
        observer: true,
        observeParents: true,
        pagination: {
            el: ".custom-swiper-pagination",
            clickable: true,
            type: "bullets",
        },
        breakpoints: {
            640: {
                slidesPerView: 2,
                slidesPerGroup: 2,
                grid: { rows: 2, fill: "row" },
                spaceBetween: 20,
            },
            1024: {
                slidesPerView: 3,
                slidesPerGroup: 3,
                grid: { rows: 2, fill: "row" },
                spaceBetween: 24,
            },
        },
    });
});

const showDeleteModal = ref(false);
const taskToDeleteId = ref(null);

const confirmDeleteTask = (taskId) => {
    taskToDeleteId.value = taskId;
    showDeleteModal.value = true;
};

const deleteTasks = () => {
    if (!taskToDeleteId.value) return;

    router.delete(
        route("tasks.destroy", {
            role: permissions.value.can_manage_users ? "admin" : "manager",
            tasks: taskToDeleteId.value,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                showDeleteModal.value = false;
                taskToDeleteId.value = null;
            },
        }
    );
};

const toogleEdit = (taskId) => {
    router.get(
        route("tasks.edit", {
            role: permissions.value.can_manage_users
                ? "admin"
                : permissions.value.can_manage_projects
                  ? "manager"
                  : "auditor",
            tasks: taskId,
        }),
    );
};

const updateStatus = (taskId, newStatus) => {
    router.patch(
        route("tasks.updateStatus", {
            role: permissions.value.can_manage_users ? "admin" : "manager",
            tasks: taskId,
        }),
        { status: newStatus },
    );
};
</script>

<template>
    <Head title="Tasks" />
    <AppSidebar>
        <div class="mb-10 space-y-6">
            <div class="flex items-center gap-4">
                <div class="relative flex-1">
                    <div
                        class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                    >
                        <svg
                            class="h-5 w-5 text-slate-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                            />
                        </svg>
                    </div>
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Search tasks by name..."
                        class="w-full pl-12 pr-4 py-3 text-sm border border-slate-200 rounded-2xl bg-white placeholder-slate-400 focus:outline-none focus:border-slate-300 transition-all shadow-sm"
                    />
                </div>

                <Listbox v-model="statusFilter">
                    <div class="relative min-w-[160px]">
                        <ListboxButton
                            class="relative w-full pl-4 pr-10 py-3 text-sm border border-slate-200 rounded-2xl bg-white text-left focus:outline-none shadow-sm cursor-pointer"
                        >
                            <span class="text-slate-700">{{
                                selectedStatusLabel
                            }}</span>
                            <span
                                class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"
                            >
                                <svg
                                    class="h-4 w-4 text-slate-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 9l-7 7-7-7"
                                    />
                                </svg>
                            </span>
                        </ListboxButton>
                        <transition
                            leave-active-class="transition duration-100 ease-in"
                            leave-from-class="opacity-100"
                            leave-to-class="opacity-0"
                        >
                            <ListboxOptions
                                class="absolute z-50 mt-2 w-full bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden focus:outline-none"
                            >
                                <ListboxOption
                                    :value="''"
                                    v-slot="{ active, selected }"
                                    as="template"
                                >
                                    <li
                                        :class="[
                                            'px-4 py-2.5 text-sm cursor-pointer flex items-center justify-between',
                                            active ? 'bg-slate-50' : '',
                                        ]"
                                    >
                                        <span
                                            :class="
                                                selected
                                                    ? 'font-semibold text-slate-900'
                                                    : 'text-slate-600'
                                            "
                                            >All Status</span
                                        >
                                        <svg
                                            v-if="selected"
                                            class="w-4 h-4 text-slate-900"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M5 13l4 4L19 7"
                                            />
                                        </svg>
                                    </li>
                                </ListboxOption>
                                <ListboxOption
                                    v-for="s in statusOptions"
                                    :key="s.value"
                                    :value="s.value"
                                    v-slot="{ active, selected }"
                                    as="template"
                                >
                                    <li
                                        :class="[
                                            'px-4 py-2.5 text-sm cursor-pointer flex items-center justify-between',
                                            active ? 'bg-slate-50' : '',
                                        ]"
                                    >
                                        <span
                                            :class="
                                                selected
                                                    ? 'font-semibold text-slate-900'
                                                    : 'text-slate-600'
                                            "
                                            >{{ s.label }}</span
                                        >
                                        <svg
                                            v-if="selected"
                                            class="w-4 h-4 text-slate-900"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M5 13l4 4L19 7"
                                            />
                                        </svg>
                                    </li>
                                </ListboxOption>
                            </ListboxOptions>
                        </transition>
                    </div>
                </Listbox>

                <Link
                    prefetch
                    v-if="permissions.can_manage_projects"
                    :href="
                        route('tasks.create', {
                            role: permissions.can_manage_users
                                ? 'admin'
                                : 'manager',
                        })
                    "
                    class="px-5 py-3 text-sm font-medium text-white bg-slate-900 rounded-2xl hover:bg-slate-800 transition-all inline-flex items-center gap-2 shadow-sm"
                >
                    <svg
                        class="w-4 h-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 4v16m8-8H4"
                        />
                    </svg>
                    New Task
                </Link>
            </div>

            <div
                class="flex items-center gap-2 p-1 bg-slate-50 rounded-2xl inline-flex border border-slate-200"
            >
                <button
                    @click="priorityFilter = ''"
                    :class="[
                        'px-5 py-2.5 text-sm font-medium rounded-xl transition-all',
                        !priorityFilter
                            ? 'bg-white text-slate-900 shadow-sm border border-slate-200'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                >
                    All
                </button>
                <button
                    v-for="p in priorityOptions"
                    :key="p.value"
                    @click="priorityFilter = p.value"
                    :class="[
                        'px-5 py-2.5 text-sm font-medium rounded-xl transition-all',
                        priorityFilter === p.value
                            ? p.color + ' shadow-sm border border-transparent'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                >
                    {{ p.label }}
                </button>
            </div>
        </div>

        <transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-2"
        >
            <div
                v-if="isStaff && activeTaskId"
                class="mb-6 flex items-center gap-3 px-5 py-3 bg-emerald-50 border border-emerald-200 rounded-2xl"
            >
                <span
                    class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse flex-shrink-0"
                ></span>
                <p class="text-sm text-emerald-700 font-medium">
                    A task is currently running — other tasks are disabled until
                    you pause or finish.
                </p>
            </div>
        </transition>

        <div class="swiper-container">
            <div class="task-swiper swiper">
                <div class="swiper-wrapper">
                    <div
                        v-for="task in props.tasks"
                        :key="task.id"
                        class="swiper-slide"
                    >
                        <div
                            :class="[
                                'group bg-white border border-slate-200 rounded-2xl transition-all duration-200 overflow-visible',
                                getCardBorderColor(task.status),
                                isStaff && isTaskDisabled(task.id)
                                    ? 'opacity-40 pointer-events-none select-none'
                                    : 'hover:shadow-xl hover:border-slate-300',
                            ]"
                        >
                            <div class="p-6 flex flex-col gap-4">
                                <div class="flex items-start gap-2">
                                    <Link
                                        prefetch
                                        :href="
                                            route('tasks.show', {
                                                role: permissions.can_manage_users
                                                    ? 'admin'
                                                    : permissions.can_manage_activity_log &&
                                                        permissions.can_manage_projects
                                                      ? 'manager'
                                                      : permissions.can_projects_read &&
                                                          !permissions.can_manage_activity_report
                                                        ? 'staff'
                                                        : 'auditor',
                                                tasks: task.id,
                                            })
                                        "
                                        class="flex-1 min-w-0"
                                    >
                                        <h3
                                            class="text-base font-semibold text-slate-900 line-clamp-2 capitalize leading-tight"
                                        >
                                            {{ task.task_name }}
                                        </h3>
                                        <span
                                            class="text-xs text-slate-400 mt-0.5 block"
                                            >{{ task.task_code }}</span
                                        >
                                    </Link>

                                    <div
                                        v-if="permissions.can_manage_projects"
                                        class="relative flex-shrink-0"
                                    >
                                        <button
                                            @click.stop.prevent="
                                                toogleOpen(task.id)
                                            "
                                            class="transition-opacity duration-200 p-1 rounded-lg hover:bg-slate-100"
                                        >
                                            <svg
                                                class="h-5 w-5 text-slate-500"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                            >
                                                <path
                                                    d="M12 13C12.5523 13 13 12.5523 13 12C13 11.4477 12.5523 11 12 11C11.4477 11 11 11.4477 11 12C11 12.5523 11.4477 13 12 13Z"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                                <path
                                                    d="M12 6C12.5523 6 13 5.55228 13 5C13 4.44772 12.5523 4 12 4C11.4477 4 11 4.44772 11 5C11 5.55228 11.4477 6 12 6Z"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                                <path
                                                    d="M12 20C12.5523 20 13 19.5523 13 19C13 18.4477 12.5523 18 12 18C11.4477 18 11 18.4477 11 19C11 19.5523 11.4477 20 12 20Z"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                            </svg>
                                        </button>
                                        <transition
                                            enter-active-class="transition-all duration-200 ease-out"
                                            enter-from-class="opacity-0 scale-95"
                                            enter-to-class="opacity-100 scale-100"
                                            leave-active-class="transition-all duration-150 ease-in"
                                            leave-from-class="opacity-100 scale-100"
                                            leave-to-class="opacity-0 scale-95"
                                        >
                                            <div
                                                v-if="
                                                    openDropdownId === task.id
                                                "
                                                class="absolute z-50 bg-white py-3 w-32 rounded-xl shadow-lg border border-slate-200 right-0 top-8"
                                            >
                                                <div
                                                    class="flex flex-col px-4 space-y-2"
                                                >
                                                    <button
                                                        @click.stop.prevent="
                                                            toogleEdit(task.id)
                                                        "
                                                        class="flex items-center gap-2 text-sm text-slate-600 hover:text-slate-900 transition-colors"
                                                    >
                                                        <svg
                                                            class="h-4 w-4"
                                                            viewBox="0 0 24 24"
                                                            fill="none"
                                                        >
                                                            <path
                                                                d="M11 3.99998H6.8C5.11984 3.99998 4.27976 3.99998 3.63803 4.32696C3.07354 4.61458 2.6146 5.07353 2.32698 5.63801C2 6.27975 2 7.11983 2 8.79998V17.2C2 18.8801 2 19.7202 2.32698 20.362C2.6146 20.9264 3.07354 21.3854 3.63803 21.673C4.27976 22 5.11984 22 6.8 22H15.2C16.8802 22 17.7202 22 18.362 21.673C18.9265 21.3854 19.3854 20.9264 19.673 20.362C20 19.7202 20 18.8801 20 17.2V13M7.99997 16H9.67452C10.1637 16 10.4083 16 10.6385 15.9447C10.8425 15.8957 11.0376 15.8149 11.2166 15.7053C11.4184 15.5816 11.5914 15.4086 11.9373 15.0627L21.5 5.49998C22.3284 4.67156 22.3284 3.32841 21.5 2.49998C20.6716 1.67156 19.3284 1.67155 18.5 2.49998L8.93723 12.0627C8.59133 12.4086 8.41838 12.5816 8.29469 12.7834C8.18504 12.9624 8.10423 13.1574 8.05523 13.3615C7.99997 13.5917 7.99997 13.8363 7.99997 14.3255V16Z"
                                                                stroke="currentColor"
                                                                stroke-width="2"
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                            />
                                                        </svg>
                                                        Edit
                                                    </button>
                                                    <button
                                                        @click.stop.prevent="
                                                            confirmDeleteTask(task.id)
                                                        "
                                                        class="flex items-center gap-2 text-sm text-rose-500 hover:text-rose-700 transition-colors"
                                                    >
                                                        <svg
                                                            class="h-4 w-4"
                                                            viewBox="0 0 24 24"
                                                            fill="none"
                                                        >
                                                            <path
                                                                d="M9 3H15M3 6H21M19 6L18.2987 16.5193C18.1935 18.0975 18.1409 18.8867 17.8 19.485C17.4999 20.0118 17.0472 20.4353 16.5017 20.6997C15.882 21 15.0911 21 13.5093 21H10.4907C8.90891 21 8.11803 21 7.49834 20.6997C6.95276 20.4353 6.50009 20.0118 6.19998 19.485C5.85911 18.8867 5.8065 18.0975 5.70129 16.5193L5 6M10 10.5V15.5M14 10.5V15.5"
                                                                stroke="currentColor"
                                                                stroke-width="2"
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                            />
                                                        </svg>
                                                        Delete
                                                    </button>
                                                </div>
                                            </div>
                                        </transition>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs text-slate-400"
                                            >By</span
                                        >
                                        <span
                                            class="text-xs font-medium text-slate-600"
                                            >{{
                                                task.created_by?.full_name ||
                                                "Unknown"
                                            }}</span
                                        >
                                    </div>
                                    <span
                                        :class="[
                                            'px-2.5 py-1 text-xs font-semibold rounded-lg capitalize',
                                            getPriorityColor(task.priority),
                                        ]"
                                    >
                                        {{ task.priority }}
                                    </span>
                                </div>

                                <!-- Timer Section -->
                                <div
                                    class="bg-slate-50 border border-slate-100 rounded-2xl p-4 transition-all duration-300"
                                >
                                    <div
                                        class="flex items-center justify-between gap-3"
                                    >
                                        <!-- Timer Display -->
                                        <div
                                            :class="[
                                                'min-w-0 transition-all duration-300',
                                                task.status === 'in_review'
                                                    ? 'flex-grow text-center'
                                                    : '',
                                            ]"
                                        >
                                            <span
                                                class="text-[10px] font-semibold uppercase tracking-widest"
                                                :class="{
                                                    'text-rose-500': getTimer(task.id).expired,
                                                    'text-emerald-600': getTimer(task.id).running,
                                                    'text-slate-400': !getTimer(task.id).running && !getTimer(task.id).expired,
                                                }"
                                            >
                                                {{ timerStatusLabel(task.id) }}
                                            </span>

                                            <div
                                                class="countdown-digits mt-0.5"
                                                :class="{
                                                    'text-rose-500 animate-pulse-soft': getTimer(task.id).expired,
                                                    'text-slate-900 font-bold': getTimer(task.id).running,
                                                    'text-slate-500': !getTimer(task.id).running && !getTimer(task.id).expired,
                                                }"
                                            >
                                                {{ fmtTime(getTimer(task.id).remaining) }}
                                            </div>

                                            <span class="text-[10px] text-slate-400 mt-1 block">
                                                {{
                                                    task.estimated_hours
                                                        ? `${task.estimated_hours}h estimated`
                                                        : "No estimate set"
                                                }}
                                            </span>
                                        </div>

                                        <!-- ============================================================ -->
                                        <!-- TOMBOL AKSI STAFF — 4 KONDISI EKSPLISIT                    -->
                                        <!-- ============================================================ -->
                                        <div
                                            v-if="
                                                isStaff &&
                                                isAssignedToTask(task) &&
                                                task.status !== 'in_review' &&
                                                task.status !== 'done'
                                            "
                                            class="flex items-center gap-2 flex-shrink-0"
                                        >
                                            <!--
                                                KONDISI 1: SAYA SUDAH JOIN & TIMER SEDANG BERJALAN
                                                → Done (disabled) + Pause/Exit + Add Time (disabled)
                                            -->
                                            <template v-if="amIJoined(task) && task.is_timer_running">
                                                <!--
                                                    Tombol Done:
                                                    - Leader: disabled saat timer jalan (harus pause dulu)
                                                    - Non-leader: selalu aktif (bisa done kapan saja)
                                                -->
                                                <button
                                                    @click.stop.prevent="openLogModal(task)"
                                                    :disabled="isTimerCreator(task)"
                                                    :class="[
                                                        'w-10 h-10 rounded-xl bg-white border flex items-center justify-center transition-all shadow-sm',
                                                        isTimerCreator(task)
                                                            ? 'border-slate-200 text-slate-400 opacity-40 cursor-not-allowed'
                                                            : 'border-slate-200 text-slate-400 hover:text-emerald-600 hover:border-emerald-300'
                                                    ]"
                                                    :title="isTimerCreator(task) ? 'Pause the timer first to mark as done' : 'Log activity & exit task'"
                                                >
                                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
                                                        <path d="M5 13L9 17L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>

                                                <!-- Tombol Pause (Leader) atau Exit (Joiner) -->
                                                <button
                                                    @click.stop.prevent="leaveTask(task.id)"
                                                    :class="[
                                                        'w-10 h-10 rounded-xl text-white flex items-center justify-center transition-all shadow-sm',
                                                        isTimerCreator(task)
                                                            ? 'bg-amber-500 hover:bg-amber-400'
                                                            : 'bg-rose-500 hover:bg-rose-400',
                                                    ]"
                                                    :title="isTimerCreator(task) ? 'Pause Task (Global)' : 'Exit Task (Personal)'"
                                                >
                                                    <!-- Icon Pause untuk Leader -->
                                                    <svg
                                                        v-if="isTimerCreator(task)"
                                                        class="w-5 h-5"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                    >
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M10 9v6m4-6v6"/>
                                                    </svg>
                                                    <!-- Icon Exit untuk Joiner -->
                                                    <svg
                                                        v-else
                                                        class="w-5 h-5"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                    >
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                                    </svg>
                                                </button>

                                                <!-- Tombol Add Time (disabled saat timer jalan) -->
                                                <button
                                                    disabled
                                                    class="w-8 h-8 rounded-xl border flex items-center justify-center transition-all shadow-sm bg-white border-slate-200 text-slate-400 opacity-40 cursor-not-allowed"
                                                    title="Pause the timer first to add time"
                                                >
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none">
                                                        <path d="M12 8V16M16 12H8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>
                                            </template>

                                            <!--
                                                KONDISI 2: SAYA SUDAH JOIN & TIMER SEDANG PAUSE/STOP
                                                → Done + Play (resume) + Add Time (semua aktif)
                                            -->
                                            <template v-else-if="amIJoined(task) && !task.is_timer_running">
                                                <!-- Tombol Done -->
                                                <button
                                                    @click.stop.prevent="openLogModal(task)"
                                                    class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center transition-all shadow-sm text-slate-400 hover:text-emerald-600 hover:border-emerald-300"
                                                    title="Mark as Done"
                                                >
                                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
                                                        <path d="M5 13L9 17L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>

                                                <!-- Tombol Play (Resume) -->
                                                <button
                                                    @click.stop.prevent="joinTask(task.id)"
                                                    :disabled="getTimer(task.id).expired || isTaskDisabled(task.id) || isMaximized(task)"
                                                    class="w-10 h-10 rounded-xl bg-slate-900 hover:bg-slate-700 text-white flex items-center justify-center transition-all shadow-sm disabled:opacity-40 disabled:cursor-not-allowed"
                                                    :title="isMaximized(task) ? 'Estimated hours reached' : 'Resume Task'"
                                                >
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none">
                                                        <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                        <path d="M9.5 8.96533C9.5 8.48805 9.5 8.24941 9.59974 8.11618C9.68666 8.00007 9.81971 7.92744 9.96438 7.9171C10.1304 7.90525 10.3311 8.03429 10.7326 8.29239L15.4532 11.3271C15.8016 11.551 15.9758 11.663 16.0359 11.8054C16.0885 11.9298 16.0885 12.0702 16.0359 12.1946C15.9758 12.337 15.8016 12.449 15.4532 12.6729L10.7326 15.7076C10.3311 15.9657 10.1304 16.0948 9.96438 16.0829C9.81971 16.0726 9.68666 15.9999 9.59974 15.8838C9.5 15.7506 9.5 15.512 9.5 15.0347V8.96533Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>

                                                <!-- Tombol Add Time: muncul untuk siapapun yang joined saat timer pause -->
                                                <button
                                                    v-if="!isMaximized(task)"
                                                    @click.stop.prevent="showAddPanel[task.id] = !showAddPanel[task.id]"
                                                    class="w-8 h-8 rounded-xl border flex items-center justify-center transition-all shadow-sm bg-white border-slate-200 hover:border-sky-300 text-slate-400 hover:text-sky-500"
                                                    title="Add Time"
                                                >
                                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none">
                                                        <path d="M12 4v16m8-8H4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>
                                            </template>

                                            <!--
                                                KONDISI 3: SAYA BELUM JOIN & TIMER SEDANG BERJALAN
                                                (staff lain yang memulai, timer masih jalan)
                                                - Jika sudah punya waktu kerja → Done + Join Task (jika masih boleh)
                                                - Jika belum pernah join → Join Task saja
                                            -->
                                            <template v-else-if="!amIJoined(task) && task.is_timer_running">
                                                <!-- Tombol Done: muncul jika sudah punya waktu kerja -->
                                                <button
                                                    v-if="exitRecord[task.id]?.totalSeconds > 0 || leaderRecord[task.id]?.accumulatedSeconds > 0"
                                                    @click.stop.prevent="openLogModal(task)"
                                                    class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center transition-all shadow-sm text-slate-400 hover:text-emerald-600 hover:border-emerald-300"
                                                    title="Log activity"
                                                >
                                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
                                                        <path d="M5 13L9 17L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>

                                                <!-- Tombol Join Task:
                                                     Muncul jika timer belum expired & total hari ini < 12 jam.
                                                     isMaximized TIDAK menyembunyikan tombol ini — user tetap
                                                     harus bisa join untuk menjalankan task.
                                                -->
                                                <button
                                                    v-if="!getTimer(task.id).expired && todayWorkedSeconds(task.id) < MAX_HOURS * 3600"
                                                    @click.stop.prevent="joinTask(task.id)"
                                                    class="px-4 h-10 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-all shadow-sm flex items-center gap-2"
                                                    title="Join this task"
                                                >
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none">
                                                        <path d="M12 4V20M20 12H4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    {{ (exitRecord[task.id]?.totalSeconds > 0 || leaderRecord[task.id]?.accumulatedSeconds > 0) ? 'Rejoin' : 'Join Task' }}
                                                </button>

                                                <!-- Info max 12h: hanya muncul jika memang sudah capai batas harian -->
                                                <span
                                                    v-else-if="todayWorkedSeconds(task.id) >= MAX_HOURS * 3600"
                                                    class="text-[10px] text-slate-400 text-center leading-tight"
                                                >
                                                    Max 12h reached
                                                </span>
                                            </template>

                                            <!--
                                                KONDISI 4: SAYA BELUM JOIN & TIMER IDLE
                                                (timer belum dimulai siapapun)
                                                → Done + Play (start) + Add Time (hanya jika belum max)
                                            -->
                                            <template v-else>
                                                <!-- Tombol Done: muncul jika sudah punya waktu kerja -->
                                                <button
                                                    v-if="exitRecord[task.id]?.totalSeconds > 0 || leaderRecord[task.id]?.accumulatedSeconds > 0"
                                                    @click.stop.prevent="openLogModal(task)"
                                                    class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center transition-all shadow-sm text-slate-400 hover:text-emerald-600 hover:border-emerald-300"
                                                    title="Log activity"
                                                >
                                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
                                                        <path d="M5 13L9 17L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>

                                                <!-- Tombol Play (Start/Rejoin):
                                                     Selalu muncul selama timer belum expired & batas harian belum capai.
                                                     isMaximized TIDAK menyembunyikan tombol ini.
                                                -->
                                                <button
                                                    v-if="!getTimer(task.id).expired && todayWorkedSeconds(task.id) < MAX_HOURS * 3600"
                                                    @click.stop.prevent="joinTask(task.id)"
                                                    :disabled="isTaskDisabled(task.id)"
                                                    class="w-10 h-10 rounded-xl flex items-center justify-center transition-all shadow-sm bg-slate-900 hover:bg-slate-700 text-white disabled:opacity-40 disabled:cursor-not-allowed"
                                                    :title="(exitRecord[task.id]?.totalSeconds > 0 || leaderRecord[task.id]?.accumulatedSeconds > 0) ? 'Rejoin Task' : 'Start Task'"
                                                >
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none">
                                                        <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                        <path d="M9.5 8.96533C9.5 8.48805 9.5 8.24941 9.59974 8.11618C9.68666 8.00007 9.81971 7.92744 9.96438 7.9171C10.1304 7.90525 10.3311 8.03429 10.7326 8.29239L15.4532 11.3271C15.8016 11.551 15.9758 11.663 16.0359 11.8054C16.0885 11.9298 16.0885 12.0702 16.0359 12.1946C15.9758 12.337 15.8016 12.449 15.4532 12.6729L10.7326 15.7076C10.3311 15.9657 10.1304 16.0948 9.96438 16.0829C9.81971 16.0726 9.68666 15.9999 9.59974 15.8838C9.5 15.7506 9.5 15.512 9.5 15.0347V8.96533Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>

                                                <!-- Info max 12h: hanya muncul jika batas harian sudah capai -->
                                                <span
                                                    v-else-if="todayWorkedSeconds(task.id) >= MAX_HOURS * 3600"
                                                    class="text-[10px] text-slate-400 text-center leading-tight"
                                                >
                                                    Max 12h reached
                                                </span>

                                                <!--
                                                    Tombol Add Time:
                                                    - Hanya disembunyikan jika isMaximized (estimasi sudah penuh / 12 jam)
                                                    - Tombol Start di atas tidak terpengaruh isMaximized
                                                -->
                                                <button
                                                    v-if="(isTimerCreator(task) || !task.timer_leader_id) && !isMaximized(task)"
                                                    @click.stop.prevent="showAddPanel[task.id] = !showAddPanel[task.id]"
                                                    class="w-8 h-8 rounded-xl border flex items-center justify-center transition-all shadow-sm bg-white border-slate-200 hover:border-sky-300 text-slate-400 hover:text-sky-500"
                                                    title="Add Time"
                                                >
                                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none">
                                                        <path d="M12 4v16m8-8H4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>
                                            </template>
                                        </div>
                                        <!-- ============================================================ -->
                                        <!-- END TOMBOL AKSI STAFF                                       -->
                                        <!-- ============================================================ -->
                                    </div>

                                    <!-- Add Time Panel -->
                                    <transition
                                        enter-active-class="transition-all duration-200 ease-out"
                                        enter-from-class="opacity-0 -translate-y-1"
                                        enter-to-class="opacity-100 translate-y-0"
                                        leave-active-class="transition-all duration-150 ease-in"
                                        leave-from-class="opacity-100 translate-y-0"
                                        leave-to-class="opacity-0 -translate-y-1"
                                    >
                                        <div
                                            v-if="
                                                isStaff &&
                                                isAssignedToTask(task) &&
                                                showAddPanel[task.id] &&
                                                task.status !== 'in_review' &&
                                                task.status !== 'done' &&
                                                !task.is_timer_running
                                            "
                                            class="mt-3 pt-3 border-t border-slate-200 flex items-center gap-2"
                                            @click.stop
                                        >
                                            <span class="text-xs text-slate-500 whitespace-nowrap">Add</span>
                                            <input
                                                type="number"
                                                v-model.number="addHourInput[task.id]"
                                                @input="validateAddHourInput(task.id)"
                                                min="1"
                                                :max="MAX_HOURS"
                                                class="w-14 text-center text-sm border border-slate-200 rounded-lg px-2 py-1 focus:outline-none focus:border-sky-400 bg-white transition-colors"
                                                @click.stop
                                            />
                                            <span class="text-xs text-slate-500">hour(s)</span>
                                            <button
                                                class="ml-auto px-3 py-1 bg-slate-900 hover:bg-slate-700 text-white text-xs font-medium rounded-lg transition-colors"
                                                @click.stop.prevent="addTime(task.id)"
                                            >
                                                Save
                                            </button>
                                        </div>
                                    </transition>
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <div class="bg-slate-50 rounded-xl p-2.5">
                                        <p class="text-[10px] text-slate-400 mb-0.5">Start Date</p>
                                        <p class="text-xs font-medium text-slate-700">
                                            {{ formatDate(task.start_date) }}
                                        </p>
                                    </div>
                                    <div class="bg-slate-50 rounded-xl p-2.5">
                                        <p class="text-[10px] text-slate-400 mb-0.5">End Date</p>
                                        <p class="text-xs font-medium text-slate-700">
                                            {{ formatDate(task.end_date) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <Listbox
                                        v-if="!isStaff"
                                        :model-value="task.status"
                                        @update:model-value="(v) => updateStatus(task.id, v)"
                                    >
                                        <div class="relative">
                                            <ListboxButton
                                                :class="[
                                                    'text-xs font-semibold px-2.5 py-1.5 rounded-lg inline-block capitalize cursor-pointer hover:ring-2 hover:ring-slate-200 transition-all',
                                                    getStatusColor(task.status),
                                                ]"
                                            >
                                                {{ (task.status || "to_do").replace(/_/g, " ") }}
                                            </ListboxButton>
                                            <transition
                                                enter-active-class="transition duration-100 ease-out"
                                                enter-from-class="transform scale-95 opacity-0"
                                                enter-to-class="transform scale-100 opacity-100"
                                                leave-active-class="transition duration-75 ease-in"
                                                leave-from-class="transform scale-100 opacity-100"
                                                leave-to-class="transform scale-95 opacity-0"
                                            >
                                                <ListboxOptions
                                                    class="absolute z-[60] mt-1 bg-white border border-slate-200 rounded-xl shadow-xl py-1 focus:outline-none min-w-[130px]"
                                                >
                                                    <ListboxOption
                                                        v-for="opt in statusOptions"
                                                        :key="opt.value"
                                                        :value="opt.value"
                                                        v-slot="{ active, selected }"
                                                    >
                                                        <li
                                                            :class="[
                                                                'px-3 py-2 text-xs cursor-pointer flex items-center justify-between',
                                                                active ? 'bg-slate-50 text-slate-900' : 'text-slate-600',
                                                            ]"
                                                        >
                                                            <span :class="selected ? 'font-bold' : ''">{{ opt.label }}</span>
                                                            <div v-if="selected" class="w-1.5 h-1.5 rounded-full bg-slate-900"></div>
                                                        </li>
                                                    </ListboxOption>
                                                </ListboxOptions>
                                            </transition>
                                        </div>
                                    </Listbox>

                                    <span
                                        v-else
                                        :class="[
                                            'text-xs font-semibold px-2.5 py-1.5 rounded-lg capitalize',
                                            getStatusColor(task.status || 'to_do'),
                                        ]"
                                    >
                                        {{ (task.status || "to_do").replace(/_/g, " ") }}
                                    </span>

                                    <div class="flex items-center gap-1.5">
                                        <!-- Jumlah member + indikator yang sedang aktif -->
                                        <span class="text-xs text-slate-400">
                                            {{ task.assigned_users?.length || 0 }}
                                            member{{ (task.assigned_users?.length || 0) !== 1 ? "s" : "" }}
                                            <template v-if="task.is_timer_running">
                                                · <span class="text-emerald-500 font-medium">
                                                    {{ (task.assigned_users || []).filter(u => u.pivot?.started_at).length }}
                                                    working
                                                </span>
                                            </template>
                                        </span>
                                        <div class="flex -space-x-1.5">
                                            <div
                                                v-for="(collab, idx) in (task.assigned_users || []).slice(0, 3)"
                                                :key="idx"
                                                class="relative"
                                                :title="collab.full_name + (collab.pivot?.started_at ? ' (working)' : '')"
                                            >
                                                <div
                                                    :class="[
                                                        'w-6 h-6 rounded-lg border-2 flex items-center justify-center text-[10px] font-medium shadow-sm transition-all overflow-hidden',
                                                        getAvatarColor(collab.full_name),
                                                        collab.pivot?.started_at
                                                            ? 'border-emerald-400 ring-1 ring-emerald-300'
                                                            : 'border-white',
                                                    ]"
                                                >
                                                    <img
                                                        v-if="collab.image && collab.image !== 'user.png'"
                                                        :src="collab.image.startsWith('http') ? collab.image : '/storage/' + collab.image"
                                                        :alt="collab.full_name"
                                                        class="h-full w-full object-cover"
                                                    />
                                                    <template v-else>
                                                        {{ getInitial(collab.full_name) }}
                                                    </template>
                                                </div>
                                                <!-- Dot hijau untuk yang sedang aktif -->
                                                <span
                                                    v-if="collab.pivot?.started_at"
                                                    class="absolute -top-0.5 -right-0.5 w-2 h-2 bg-emerald-500 rounded-full border border-white"
                                                ></span>
                                            </div>
                                            <div
                                                v-if="(task.assigned_users?.length || 0) > 3"
                                                class="w-6 h-6 rounded-lg bg-slate-100 border-2 border-white flex items-center justify-center text-[10px] font-medium text-slate-600 shadow-sm"
                                            >
                                                +{{ task.assigned_users.length - 3 }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="custom-swiper-pagination"></div>
            </div>
        </div>

        <div
            v-if="props.tasks.length === 0"
            class="py-12 text-center bg-white rounded-2xl border border-slate-200 mt-6"
        >
            <div class="w-20 h-20 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-slate-900 mb-2">No tasks found</h3>
            <p class="text-sm text-slate-400">
                Try adjusting your search or filters to find what you're looking for.
            </p>
        </div>

        <!-- Activity Log Modal -->
        <Modal :show="logModalOpen" @close="logModalOpen = false">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-slate-900">
                        Log Task Activity
                    </h2>
                    <button
                        @click="logModalOpen = false"
                        class="text-slate-400 hover:text-slate-600"
                    >
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitLog" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Activity Date -->
                        <div>
                            <InputLabel
                                for="activity_date"
                                value="Activity Date"
                                class="text-slate-600 font-semibold mb-1.5"
                            />
                            <div class="relative group">
                                <div
                                    class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl shadow-sm text-sm font-medium text-slate-700 flex items-center gap-3 cursor-pointer group-hover:border-indigo-400 transition-all duration-200 active:scale-[0.98]"
                                    @click="$refs.dateInput.showPicker()"
                                >
                                    <div class="p-2 bg-indigo-50 rounded-lg group-hover:bg-indigo-100 transition-colors">
                                        <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <span class="truncate">{{ fmtFullDate(logForm.activity_date) }}</span>
                                </div>
                                <input
                                    ref="dateInput"
                                    type="date"
                                    class="absolute inset-0 opacity-0 cursor-pointer"
                                    v-model="logForm.activity_date"
                                    required
                                />
                            </div>
                            <InputError class="mt-2" :message="logForm.errors.activity_date"/>
                        </div>

                        <!-- Duration HH:MM:SS -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <InputLabel value="Duration (HH:MM:SS)" class="text-slate-600 font-semibold"/>
                                <span class="text-[10px] font-bold text-indigo-500 bg-indigo-50 px-2 py-0.5 rounded-full uppercase tracking-wider">
                                    {{ humanDuration }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2 p-1 bg-slate-50 border border-slate-200 rounded-xl">
                                <!-- Hours -->
                                <div class="relative flex-1">
                                    <input type="number" v-model.number="durationInputs.h" min="0" max="12" class="w-full text-center border-none bg-transparent focus:ring-0 text-lg font-bold text-slate-700" placeholder="00"/>
                                    <span class="absolute top-0 right-1 text-[8px] text-slate-400 uppercase font-bold">Hrs</span>
                                </div>
                                <span class="text-slate-300 font-bold">:</span>
                                <!-- Minutes -->
                                <div class="relative flex-1">
                                    <input type="number" v-model.number="durationInputs.m" min="0" max="59" class="w-full text-center border-none bg-transparent focus:ring-0 text-lg font-bold text-slate-700" placeholder="00"/>
                                    <span class="absolute top-0 right-1 text-[8px] text-slate-400 uppercase font-bold">Min</span>
                                </div>
                                <span class="text-slate-300 font-bold">:</span>
                                <!-- Seconds -->
                                <div class="relative flex-1">
                                    <input type="number" v-model.number="durationInputs.s" min="0" max="59" class="w-full text-center border-none bg-transparent focus:ring-0 text-lg font-bold text-slate-700" placeholder="00"/>
                                    <span class="absolute top-0 right-1 text-[8px] text-slate-400 uppercase font-bold">Sec</span>
                                </div>
                            </div>
                            <InputError class="mt-2" :message="logForm.errors.duration_hours"/>
                        </div>
                    </div>

                    <div>
                        <InputLabel
                            for="description"
                            value="Activity Description"
                            class="text-slate-600 font-semibold mb-1.5"
                        />
                        <textarea
                            id="description"
                            class="mt-1 block w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm"
                            v-model="logForm.description"
                            rows="4"
                            placeholder="What have you accomplished today?"
                            required
                        ></textarea>
                        <InputError class="mt-2" :message="logForm.errors.description"/>
                    </div>

                    <!-- Mark as Done Section -->
                    <!-- NON-LEADER: Info bahwa log akan disimpan tapi timer tetap jalan -->
                    <div
                        v-if="!isModalLeader"
                        class="bg-sky-50 border border-sky-100 p-4 rounded-xl flex items-start gap-3"
                    >
                        <div class="mt-1">
                            <input
                                type="checkbox"
                                id="confirm_log"
                                required
                                v-model="logForm.mark_as_done"
                                class="w-5 h-5 rounded border-slate-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                            />
                        </div>
                        <div class="flex-1">
                            <label for="confirm_log" class="text-sm font-bold text-sky-800 cursor-pointer select-none">
                                I confirm this activity is accurate and I'm ready to exit this task
                            </label>
                            <p class="text-xs text-sky-600 mt-1 leading-relaxed">
                                Your activity will be recorded and you will <span class="font-bold underline">exit</span> this task.
                                The timer will <span class="font-bold">keep running</span> for other members still working.
                            </p>
                        </div>
                    </div>

                    <!-- LEADER: Checkbox submit for approval -->
                    <div
                        v-if="isModalLeader"
                        class="bg-indigo-50 border border-indigo-100 p-4 rounded-xl flex items-start gap-3 transition-all duration-300"
                        :class="{ 'bg-emerald-50 border-emerald-100': logForm.mark_as_done }"
                    >
                        <div class="mt-1">
                            <input
                                type="checkbox"
                                id="mark_as_done"
                                required
                                v-model="logForm.mark_as_done"
                                class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                            />
                        </div>
                        <div class="flex-1">
                            <label for="mark_as_done" class="text-sm font-bold text-slate-800 cursor-pointer select-none">
                                I have finished this task and am ready to submit for Manager review
                            </label>
                            <p
                                class="text-xs mt-1 leading-relaxed"
                                :class="logForm.mark_as_done ? 'text-emerald-700' : 'text-slate-500'"
                            >
                                Selecting this will change the task status to
                                <span class="font-bold underline">"In Review"</span>.
                                Please ensure all work is complete before checking this box.
                            </p>
                        </div>
                        <div v-if="logForm.mark_as_done" class="text-emerald-500 animate-pulse">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 mt-8">
                        <SecondaryButton @click="logModalOpen = false" class="rounded-xl px-6">
                            Cancel
                        </SecondaryButton>
                        <PrimaryButton
                            class="bg-indigo-600 hover:bg-indigo-700 shadow-lg shadow-indigo-200 rounded-xl px-8"
                            :class="{ 'opacity-25': logForm.processing || !logForm.mark_as_done }"
                            :disabled="logForm.processing || !logForm.mark_as_done"
                        >
                            <span v-if="logForm.processing">Submitting...</span>
                            <span v-else>Submit Activity Log</span>
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Delete Confirmation Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false" max-width="md">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-12 h-12 rounded-full bg-rose-100 flex items-center justify-center text-rose-600 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Delete Task Permanently?</h2>
                        <p class="text-sm text-slate-500 mt-1 leading-relaxed">
                            Are you sure you want to delete this task? This action will:
                        </p>
                        <ul class="text-xs text-rose-600 mt-2 space-y-1 list-disc list-inside font-medium">
                            <li>Permanently remove all staff assignments</li>
                            <li>Delete associated activity logs & time tracking data</li>
                            <li>Break any existing task dependencies</li>
                            <li>Impact productivity and workload reports</li>
                        </ul>
                        <p class="text-[11px] text-slate-400 mt-3 italic">
                            *This action is irreversible and cannot be undone.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <SecondaryButton @click="showDeleteModal = false" class="rounded-xl px-6">
                        Cancel
                    </SecondaryButton>
                    <button
                        @click="deleteTasks"
                        class="px-6 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold rounded-xl transition-all shadow-lg shadow-rose-100"
                    >
                        Delete Task
                    </button>
                </div>
            </div>
        </Modal>
    </AppSidebar>
</template>

<style scoped>
/* Hide spin buttons in Chrome, Safari, Edge, Opera */
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

/* Hide spin buttons in Firefox */
input[type="number"] {
    -moz-appearance: textfield;
}

.swiper-container {
    position: relative;
    width: 100%;
}
.task-swiper {
    position: relative;
    overflow: hidden;
    height: auto;
    padding: 0 40px 50px;
}
.swiper-wrapper {
    height: auto;
}
.swiper-slide {
    height: auto;
}

.custom-swiper-pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 24px;
    z-index: 10;
}
:deep(.custom-swiper-pagination .swiper-pagination-bullet) {
    width: 10px;
    height: 10px;
    background: #cbd5e1;
    opacity: 0.7;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.3s ease;
    margin: 0 !important;
    display: inline-block;
}
:deep(.custom-swiper-pagination .swiper-pagination-bullet-active) {
    background: #334155;
    opacity: 1;
    transform: scale(1.2);
    width: 12px;
    height: 12px;
}
:deep(.custom-swiper-pagination .swiper-pagination-bullet:hover) {
    opacity: 1;
    background: #64748b;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.countdown-digits {
    font-family: "Courier New", Courier, monospace;
    font-size: 1.55rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    line-height: 1;
    transition: color 0.3s ease;
}

@keyframes pulse-soft {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.45; }
}
.animate-pulse-soft {
    animation: pulse-soft 1.6s ease-in-out infinite;
}

select {
    background-image: none;
}

::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}
::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 10px;
}
::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>
