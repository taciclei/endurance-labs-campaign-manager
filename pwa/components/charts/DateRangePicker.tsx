"use client";

import { useState } from "react";
import {
  Box,
  Button,
  Menu,
  MenuItem,
  Typography,
  TextField,
  Divider,
} from "@mui/material";
import {
  CalendarMonth as CalendarIcon,
  KeyboardArrowDown as ArrowIcon,
} from "@mui/icons-material";
import { format, subDays, subMonths, startOfMonth, endOfMonth } from "date-fns";
import { fr } from "date-fns/locale";

interface DateRange {
  startDate: Date;
  endDate: Date;
}

interface DateRangePickerProps {
  value: DateRange;
  onChange: (range: DateRange) => void;
}

const presets = [
  {
    label: "7 derniers jours",
    getValue: () => ({
      startDate: subDays(new Date(), 7),
      endDate: new Date(),
    }),
  },
  {
    label: "30 derniers jours",
    getValue: () => ({
      startDate: subDays(new Date(), 30),
      endDate: new Date(),
    }),
  },
  {
    label: "90 derniers jours",
    getValue: () => ({
      startDate: subDays(new Date(), 90),
      endDate: new Date(),
    }),
  },
  {
    label: "Ce mois",
    getValue: () => ({
      startDate: startOfMonth(new Date()),
      endDate: new Date(),
    }),
  },
  {
    label: "Mois dernier",
    getValue: () => ({
      startDate: startOfMonth(subMonths(new Date(), 1)),
      endDate: endOfMonth(subMonths(new Date(), 1)),
    }),
  },
  {
    label: "Cette année",
    getValue: () => ({
      startDate: new Date(new Date().getFullYear(), 0, 1),
      endDate: new Date(),
    }),
  },
];

export const DateRangePicker = ({ value, onChange }: DateRangePickerProps) => {
  const [anchorEl, setAnchorEl] = useState<null | HTMLElement>(null);
  const open = Boolean(anchorEl);

  const handleClick = (event: React.MouseEvent<HTMLButtonElement>) => {
    setAnchorEl(event.currentTarget);
  };

  const handleClose = () => {
    setAnchorEl(null);
  };

  const handlePresetSelect = (preset: (typeof presets)[0]) => {
    onChange(preset.getValue());
    handleClose();
  };

  const formatDateRange = () => {
    const start = format(value.startDate, "d MMM yyyy", { locale: fr });
    const end = format(value.endDate, "d MMM yyyy", { locale: fr });
    return `${start} - ${end}`;
  };

  return (
    <Box>
      <Button
        variant="outlined"
        startIcon={<CalendarIcon />}
        endIcon={<ArrowIcon />}
        onClick={handleClick}
        sx={{
          textTransform: "none",
          borderRadius: 2,
          px: 2,
          py: 1,
          borderColor: "#e2e8f0",
          color: "#475569",
          "&:hover": {
            borderColor: "#2563eb",
            backgroundColor: "#eff6ff",
          },
        }}
      >
        <Typography variant="body2" sx={{ fontWeight: 500 }}>
          {formatDateRange()}
        </Typography>
      </Button>

      <Menu
        anchorEl={anchorEl}
        open={open}
        onClose={handleClose}
        PaperProps={{
          sx: {
            borderRadius: 2,
            mt: 1,
            minWidth: 200,
            boxShadow: "0 4px 20px rgba(0,0,0,0.1)",
          },
        }}
      >
        <Box sx={{ px: 2, py: 1 }}>
          <Typography
            variant="overline"
            sx={{ color: "#64748b", fontWeight: 600, fontSize: "0.65rem" }}
          >
            Périodes prédéfinies
          </Typography>
        </Box>
        {presets.map((preset) => (
          <MenuItem
            key={preset.label}
            onClick={() => handlePresetSelect(preset)}
            sx={{
              py: 1.5,
              "&:hover": {
                backgroundColor: "#eff6ff",
              },
            }}
          >
            <Typography variant="body2">{preset.label}</Typography>
          </MenuItem>
        ))}
        <Divider sx={{ my: 1 }} />
        <Box sx={{ px: 2, py: 1 }}>
          <Typography
            variant="overline"
            sx={{ color: "#64748b", fontWeight: 600, fontSize: "0.65rem" }}
          >
            Période personnalisée
          </Typography>
          <Box sx={{ display: "flex", gap: 1, mt: 1 }}>
            <TextField
              type="date"
              size="small"
              value={format(value.startDate, "yyyy-MM-dd")}
              onChange={(e) =>
                onChange({
                  ...value,
                  startDate: new Date(e.target.value),
                })
              }
              sx={{ flex: 1 }}
            />
            <TextField
              type="date"
              size="small"
              value={format(value.endDate, "yyyy-MM-dd")}
              onChange={(e) =>
                onChange({
                  ...value,
                  endDate: new Date(e.target.value),
                })
              }
              sx={{ flex: 1 }}
            />
          </Box>
        </Box>
      </Menu>
    </Box>
  );
};

// Hook for managing date range state
export const useDateRange = (defaultDays: number = 30) => {
  const [dateRange, setDateRange] = useState<DateRange>({
    startDate: subDays(new Date(), defaultDays),
    endDate: new Date(),
  });

  return { dateRange, setDateRange };
};
