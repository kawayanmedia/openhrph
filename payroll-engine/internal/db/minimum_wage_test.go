package db

import (
	"testing"

	"github.com/kawayanmedia/openhrph-payroll-engine/internal/model"
	"github.com/kawayanmedia/openhrph-payroll-engine/internal/money"
)

func TestResolveMinimumWageRequiresExplicitApplicableWageOrder(t *testing.T) {
	validWage := model.MinimumWage{
		Region:        "CALABARZON",
		Industry:      "NON-AGRICULTURE",
		WageOrder:     "IVA-23",
		Amount:        money.Centavos(60000),
		EffectiveFrom: "2026-10-26",
	}

	tests := []struct {
		name     string
		employee model.Employee
		wages    []model.MinimumWage
		want     money.Centavos
		wantErr  bool
	}{
		{
			name:     "exact regional industry wage order",
			employee: model.Employee{Region: "calabarzon", Industry: "non-agriculture"},
			wages:    []model.MinimumWage{validWage},
			want:     money.Centavos(60000),
		},
		{
			name:     "explicit general industry row for the same region",
			employee: model.Employee{Region: "CALABARZON", Industry: "AGRICULTURE"},
			wages: []model.MinimumWage{{
				Region: "CALABARZON", Industry: "GENERAL", WageOrder: "IVA-23",
				Amount: money.Centavos(55000), EffectiveFrom: "2026-10-26",
			}},
			want: money.Centavos(55000),
		},
		{
			name:     "exact industry row takes precedence over a later general row",
			employee: model.Employee{Region: "CALABARZON", Industry: "NON-AGRICULTURE"},
			wages: []model.MinimumWage{
				validWage,
				{Region: "CALABARZON", Industry: "GENERAL", WageOrder: "IVA-24", Amount: money.Centavos(65000), EffectiveFrom: "2026-11-01"},
			},
			want: money.Centavos(60000),
		},
		{
			name:     "conflicting rates for the same applicable date are rejected",
			employee: model.Employee{Region: "CALABARZON", Industry: "NON-AGRICULTURE"},
			wages: []model.MinimumWage{
				validWage,
				{Region: "CALABARZON", Industry: "NON-AGRICULTURE", WageOrder: "IVA-24", Amount: money.Centavos(65000), EffectiveFrom: "2026-10-26"},
			},
			wantErr: true,
		},
		{
			name:     "missing region does not use configured NCR default",
			employee: model.Employee{Industry: "NON-AGRICULTURE"},
			wages:    []model.MinimumWage{validWage},
			wantErr:  true,
		},
		{
			name:     "missing industry does not use configured default",
			employee: model.Employee{Region: "CALABARZON"},
			wages:    []model.MinimumWage{validWage},
			wantErr:  true,
		},
		{
			name:     "another region is not a fallback",
			employee: model.Employee{Region: "NCR", Industry: "NON-AGRICULTURE"},
			wages:    []model.MinimumWage{validWage},
			wantErr:  true,
		},
		{
			name:     "another industry is not a fallback",
			employee: model.Employee{Region: "CALABARZON", Industry: "AGRICULTURE"},
			wages:    []model.MinimumWage{validWage},
			wantErr:  true,
		},
		{
			name:     "blank region on statutory row is not a wildcard",
			employee: model.Employee{Region: "CALABARZON", Industry: "NON-AGRICULTURE"},
			wages: []model.MinimumWage{{
				Industry: "NON-AGRICULTURE", WageOrder: "IVA-23",
				Amount: money.Centavos(60000), EffectiveFrom: "2026-10-26",
			}},
			wantErr: true,
		},
		{
			name:     "missing wage order identifier is rejected",
			employee: model.Employee{Region: "CALABARZON", Industry: "NON-AGRICULTURE"},
			wages: []model.MinimumWage{{
				Region: "CALABARZON", Industry: "NON-AGRICULTURE",
				Amount: money.Centavos(60000), EffectiveFrom: "2026-10-26",
			}},
			wantErr: true,
		},
		{
			name:     "missing effective date is rejected",
			employee: model.Employee{Region: "CALABARZON", Industry: "NON-AGRICULTURE"},
			wages: []model.MinimumWage{{
				Region: "CALABARZON", Industry: "NON-AGRICULTURE", WageOrder: "IVA-23",
				Amount: money.Centavos(60000),
			}},
			wantErr: true,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			cfg := model.Config{
				DefaultRegion:   "NCR",
				DefaultIndustry: "NON-AGRICULTURE",
				MinimumWages:    tt.wages,
			}

			got, err := resolveMinimumWage(cfg, tt.employee)
			if tt.wantErr {
				if err == nil {
					t.Fatalf("resolveMinimumWage() error = nil, want an error")
				}
				return
			}

			if err != nil {
				t.Fatalf("resolveMinimumWage() error = %v", err)
			}

			if got != tt.want {
				t.Fatalf("resolveMinimumWage() = %v, want %v", got, tt.want)
			}
		})
	}
}
