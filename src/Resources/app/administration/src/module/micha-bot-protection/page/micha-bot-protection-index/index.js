import template from './micha-bot-protection-index.html.twig';
import './micha-bot-protection-index.css';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('micha-bot-protection-index', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    data() {
        return {
            isLoading: true,
            attempts: [],
            totalAll: 0,
            countToday: 0,
            countWeek: 0,
            chartDays: [],
            aiLoading: false,
            aiResult: null,
            aiError: null,
            isSavingConfig: false,
        };
    },

    computed: {
        attemptRepository() {
            return this.repositoryFactory.create('micha_bot_protection_attempt');
        },

        recentAttempts() {
            return this.attempts.slice(0, 50);
        },

        maxChartCount() {
            return Math.max(1, ...this.chartDays.map((day) => day.count));
        },
    },

    created() {
        this.loadData();
    },

    methods: {
        async loadData() {
            this.isLoading = true;

            try {
                const context = Shopware.Context.api;

                const rangeStart = new Date();
                rangeStart.setDate(rangeStart.getDate() - 13);
                rangeStart.setHours(0, 0, 0, 0);

                const criteria = new Criteria(1, 500);
                criteria.addFilter(Criteria.range('createdAt', {
                    gte: rangeStart.toISOString(),
                }));
                criteria.addSorting(Criteria.sort('createdAt', 'DESC'));

                const result = await this.attemptRepository.search(criteria, context);
                this.attempts = Array.from(result);

                const totalCriteria = new Criteria(1, 1);
                totalCriteria.setTotalCountMode(1);
                const totalResult = await this.attemptRepository.search(totalCriteria, context);
                this.totalAll = totalResult.total;

                this.computeStats();
            } catch (error) {
                this.createNotificationError({
                    message: this.$tc('michaBotProtection.dashboard.loadError'),
                });
            } finally {
                this.isLoading = false;
            }
        },

        computeStats() {
            const now = new Date();
            const todayStart = new Date(now);
            todayStart.setHours(0, 0, 0, 0);

            const weekStart = new Date(now);
            weekStart.setDate(weekStart.getDate() - 6);
            weekStart.setHours(0, 0, 0, 0);

            this.countToday = 0;
            this.countWeek = 0;

            const buckets = new Map();
            for (let i = 13; i >= 0; i -= 1) {
                const day = new Date(now);
                day.setDate(day.getDate() - i);
                buckets.set(this.dayKey(day), {
                    label: `${day.getDate()}.${day.getMonth() + 1}.`,
                    count: 0,
                });
            }

            this.attempts.forEach((attempt) => {
                const created = new Date(attempt.createdAt);

                if (created >= todayStart) {
                    this.countToday += 1;
                }
                if (created >= weekStart) {
                    this.countWeek += 1;
                }

                const bucket = buckets.get(this.dayKey(created));
                if (bucket) {
                    bucket.count += 1;
                }
            });

            this.chartDays = Array.from(buckets.values());
        },

        dayKey(date) {
            return `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;
        },

        barHeight(count) {
            return `${Math.max(2, Math.round((count / this.maxChartCount) * 100))}%`;
        },

        formatDate(value) {
            return new Date(value).toLocaleString();
        },

        reasonLabel(reason) {
            const key = `michaBotProtection.reasons.${reason}`;
            const translated = this.$tc(key);
            return translated === key ? reason : translated;
        },

        endpointLabel(endpoint) {
            const key = `michaBotProtection.endpoints.${endpoint}`;
            const translated = this.$tc(key);
            return translated === key ? endpoint : translated;
        },

        async runAiAnalysis() {
            this.aiLoading = true;
            this.aiResult = null;
            this.aiError = null;

            try {
                const httpClient = Shopware.Application.getContainer('init').httpClient;
                const loginService = Shopware.Service('loginService');

                const response = await httpClient.post(
                    'micha-bot-protection/analyze',
                    {},
                    {
                        headers: {
                            Authorization: `Bearer ${loginService.getToken()}`,
                        },
                    },
                );

                if (response.data.success) {
                    this.aiResult = response.data.analysis;
                } else {
                    this.aiError = response.data.error ?? this.$tc('michaBotProtection.ai.unknownError');
                }
            } catch (error) {
                const serverMessage = error?.response?.data?.error;
                this.aiError = serverMessage ?? `${this.$tc('michaBotProtection.ai.networkError')}: ${error.message}`;
            } finally {
                this.aiLoading = false;
            }
        },

        async saveConfig() {
            this.isSavingConfig = true;

            try {
                await this.$refs.systemConfig.saveAll();
                this.createNotificationSuccess({
                    message: this.$tc('michaBotProtection.settings.saveSuccess'),
                });
            } catch (error) {
                this.createNotificationError({
                    message: this.$tc('michaBotProtection.settings.saveError'),
                });
            } finally {
                this.isSavingConfig = false;
            }
        },
    },
});
