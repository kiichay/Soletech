"use client"

import { useState } from "react"
import { View, Text, Modal, StyleSheet, TouchableOpacity, ScrollView, Alert } from "react-native"
import { Ionicons } from "@expo/vector-icons"

interface Plan {
  id: number
  name: string
  price: number
  features: string[]
}

interface SubscriptionModalProps {
  visible: boolean
  onClose: () => void
  currentPlan?: string
  plans?: Plan[]
}

export default function SubscriptionModal({
  visible,
  onClose,
  currentPlan = "Free",
  plans = [
    {
      id: 1,
      name: "Free",
      price: 0,
      features: ["Inventory", "Orders", "Messages", "Create Items"],
    },
    {
      id: 2,
      name: "Premium",
      price: 499,
      features: ["All Free features", "Statistics", "Designs", "Priority Support"],
    },
    {
      id: 3,
      name: "Enterprise",
      price: 999,
      features: ["All Premium features", "Unlimited Items", "Advanced Analytics", "Dedicated Support"],
    },
  ],
}: SubscriptionModalProps) {
  const [selectedPlan, setSelectedPlan] = useState<number | null>(null)

  const handleSubscribe = (planId: number, planName: string) => {
    Alert.alert("Subscribe", `Proceed to payment for ${planName} plan?`, [
      { text: "Cancel", onPress: () => {} },
      {
        text: "Continue",
        onPress: () => {
          Alert.alert("Success", "Subscription updated!")
          onClose()
        },
      },
    ])
  }

  return (
    <Modal visible={visible} animationType="slide" transparent={true}>
      <View style={styles.container}>
        <View style={styles.modalContent}>
          {/* Header */}
          <View style={styles.header}>
            <Text style={styles.headerTitle}>Manage Subscription</Text>
            <TouchableOpacity onPress={onClose}>
              <Ionicons name="close" size={28} color="#8b4513" />
            </TouchableOpacity>
          </View>

          <ScrollView style={styles.scrollContent}>
            {/* Current Plan Info */}
            <View style={styles.currentPlanSection}>
              <Text style={styles.sectionTitle}>Current Plan</Text>
              <View style={styles.currentPlanCard}>
                <Text style={styles.planName}>{currentPlan}</Text>
                <Text style={styles.planPrice}>₱{plans.find((p) => p.name === currentPlan)?.price || 0}/month</Text>
              </View>
            </View>

            {/* Available Plans */}
            <View style={styles.plansSection}>
              <Text style={styles.sectionTitle}>Available Plans</Text>
              {plans.map((plan) => (
                <View key={plan.id} style={[styles.planCard, currentPlan === plan.name && styles.currentPlanHighlight]}>
                  <View style={styles.planHeader}>
                    <Text style={styles.planTitle}>{plan.name}</Text>
                    {currentPlan === plan.name && (
                      <View style={styles.currentBadge}>
                        <Text style={styles.badgeText}>Current</Text>
                      </View>
                    )}
                  </View>

                  <Text style={styles.planPriceText}>₱{plan.price}/month</Text>

                  <View style={styles.featuresList}>
                    {plan.features.map((feature, index) => (
                      <View key={index} style={styles.featureItem}>
                        <Ionicons name="checkmark-circle" size={16} color="#28a745" />
                        <Text style={styles.featureText}>{feature}</Text>
                      </View>
                    ))}
                  </View>

                  {currentPlan !== plan.name && (
                    <TouchableOpacity style={styles.upgradeButton} onPress={() => handleSubscribe(plan.id, plan.name)}>
                      <Text style={styles.upgradeButtonText}>
                        {plan.price > (plans.find((p) => p.name === currentPlan)?.price || 0) ? "Upgrade" : "Downgrade"}
                      </Text>
                    </TouchableOpacity>
                  )}
                </View>
              ))}
            </View>
          </ScrollView>

          {/* Close Button */}
          <TouchableOpacity style={styles.closeButton} onPress={onClose}>
            <Text style={styles.closeButtonText}>Close</Text>
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
  )
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "rgba(0, 0, 0, 0.5)",
    justifyContent: "flex-end",
  },
  modalContent: {
    backgroundColor: "#fff8ef",
    borderTopLeftRadius: 20,
    borderTopRightRadius: 20,
    maxHeight: "90%",
    paddingBottom: 20,
  },
  header: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    paddingHorizontal: 20,
    paddingVertical: 16,
    borderBottomWidth: 2,
    borderBottomColor: "#deb887",
  },
  headerTitle: {
    fontSize: 20,
    fontWeight: "bold",
    color: "#8b4513",
  },
  scrollContent: {
    paddingHorizontal: 16,
    paddingVertical: 16,
  },
  currentPlanSection: {
    marginBottom: 24,
  },
  sectionTitle: {
    fontSize: 16,
    fontWeight: "bold",
    color: "#8b4513",
    marginBottom: 12,
  },
  currentPlanCard: {
    backgroundColor: "#e2d5c6",
    borderRadius: 12,
    padding: 16,
    borderWidth: 2,
    borderColor: "#deb887",
  },
  planName: {
    fontSize: 18,
    fontWeight: "bold",
    color: "#8b4513",
  },
  planPrice: {
    fontSize: 14,
    color: "#5d4e37",
    marginTop: 8,
  },
  plansSection: {
    marginBottom: 16,
  },
  planCard: {
    backgroundColor: "#fffbe9",
    borderRadius: 12,
    padding: 16,
    marginBottom: 12,
    borderWidth: 2,
    borderColor: "#e3c7a1",
  },
  currentPlanHighlight: {
    borderColor: "#8b4513",
    backgroundColor: "#fbe9d0",
  },
  planHeader: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginBottom: 8,
  },
  planTitle: {
    fontSize: 16,
    fontWeight: "bold",
    color: "#8b4513",
  },
  currentBadge: {
    backgroundColor: "#8b4513",
    paddingVertical: 4,
    paddingHorizontal: 8,
    borderRadius: 6,
  },
  badgeText: {
    color: "#fff",
    fontSize: 11,
    fontWeight: "600",
  },
  planPriceText: {
    fontSize: 14,
    fontWeight: "600",
    color: "#543217",
    marginBottom: 12,
  },
  featuresList: {
    gap: 8,
    marginBottom: 12,
  },
  featureItem: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  featureText: {
    fontSize: 13,
    color: "#775c3b",
  },
  upgradeButton: {
    backgroundColor: "#deb887",
    paddingVertical: 10,
    borderRadius: 8,
    alignItems: "center",
  },
  upgradeButtonText: {
    color: "#fff",
    fontWeight: "600",
    fontSize: 14,
  },
  closeButton: {
    marginHorizontal: 16,
    marginTop: 8,
    backgroundColor: "#6c757d",
    paddingVertical: 12,
    borderRadius: 8,
    alignItems: "center",
  },
  closeButtonText: {
    color: "#fff",
    fontWeight: "600",
    fontSize: 14,
  },
})
